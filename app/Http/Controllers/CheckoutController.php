<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CheckoutController extends Controller
{
    public function start(Request $request, ?Course $course = null, ?Plan $plan = null): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $cycle = $plan ? $request->validate(['billing_cycle' => 'required|in:monthly,yearly'])['billing_cycle'] : null;
        $payment = Payment::firstOrCreate(['user_id' => $request->user()->id, 'course_id' => $course?->id, 'plan_id' => $plan?->id, 'billing_cycle' => $cycle, 'status' => 'pending'], ['amount' => $course?->price ?? ($cycle === 'yearly' ? $plan->yearly_price : $plan->monthly_price), 'currency' => 'PKR', 'provider' => 'jazzcash', 'reference' => 'FG-'.Str::upper(Str::random(16))]);

        return redirect()->route('checkout.show', $payment);
    }

    public function show(Request $request, Payment $payment): View
    {
        abort_unless($payment->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        return view('workspace.checkout', compact('payment') + ['reviews' => DB::table('payment_reviews')->where('payment_id', $payment->id)->latest('id')->get()]);
    }

    public function receipt(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id && in_array($payment->status, ['pending', 'failed']) && ! $payment->gateway_session_id, 403);
        $request->merge(['transaction_reference' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('transaction_reference')))]);
        $data = $request->validate(['provider' => 'required|in:jazzcash,easypaisa', 'transaction_reference' => ['required', 'string', 'max:160', Rule::unique('payments', 'transaction_reference')->where('provider', $request->input('provider'))->ignore($payment->id)], 'receipt' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120']);
        DB::transaction(function () use ($request, $payment, $data): void {
            $current = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless(in_array($current->status, ['pending', 'failed']) && ! $current->gateway_session_id, 409);
            $current->update(['provider' => $data['provider'], 'status' => 'pending', 'review_note' => null, 'transaction_reference' => $data['transaction_reference'], 'receipt_path' => $request->file('receipt')->store('receipts', 'local')]);
        });

        return back()->with('success', 'Receipt received. Access will be enabled after the administrator verifies your payment.');
    }

    public function payments(Request $request): View
    {
        return view('workspace.payments', ['payments' => Payment::with('user', 'course')->when(! $request->user()->isAdmin(), fn ($q) => $q->where('user_id', $request->user()->id))->latest()->paginate(25), 'subscriptions' => $request->user()->subscriptions()->with('plan')->latest()->get()]);
    }

    public function downloadReceipt(Request $request, Payment $payment): StreamedResponse
    {
        abort_unless($payment->receipt_path && ($payment->user_id === $request->user()->id || $request->user()->isAdmin()), 403);

        abort_unless(Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->download($payment->receipt_path);
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() && $payment->receipt_path && $payment->transaction_reference && in_array($payment->provider, ['jazzcash', 'easypaisa']), 403);
        DB::transaction(function () use ($payment, $request): void {
            $current = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($current->status === 'pending', 409, 'This payment has already been reviewed.');
            $this->fulfill($current);
            $this->recordReview($current, $request->user()->id, 'approved', 'Transfer independently verified by administrator.');
        });

        return back()->with('success', 'Verified payment approved and access granted.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['review_note' => 'required|string|min:10|max:2000']);
        DB::transaction(function () use ($request, $payment, $data): void {
            $current = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($current->status === 'pending' && $current->receipt_path && ! $current->gateway_session_id, 409);
            $current->update(['status' => 'failed', 'review_note' => $data['review_note']]);
            $this->recordReview($current, $request->user()->id, 'rejected', $data['review_note']);
        });

        return back()->with('success', 'Receipt returned with feedback. The learner can submit a corrected receipt.');
    }

    private function recordReview(Payment $payment, int $reviewerId, string $decision, string $note): void
    {
        DB::table('payment_reviews')->insert(['payment_id' => $payment->id, 'reviewer_id' => $reviewerId, 'decision' => $decision, 'note' => $note, 'receipt_path' => $payment->receipt_path, 'transaction_reference' => $payment->transaction_reference, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function fulfill(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'pending') {
                return;
            }
            $payment->update(['status' => 'paid']);
            if ($payment->course_id) {
                Enrollment::firstOrCreate(['user_id' => $payment->user_id, 'course_id' => $payment->course_id]);
            }
            if ($payment->plan_id) {
                Subscription::where('user_id', $payment->user_id)->where('status', 'active')->update(['status' => 'cancelled']);
                Subscription::create(['user_id' => $payment->user_id, 'plan_id' => $payment->plan_id, 'billing_cycle' => $payment->billing_cycle, 'status' => 'active', 'starts_at' => now(), 'ends_at' => $payment->billing_cycle === 'yearly' ? now()->addYear() : now()->addMonth()]);
            }
        });
    }

    public function stripe(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id && $payment->status === 'pending', 403);
        abort_unless(config('services.stripe.secret'), 503, 'Stripe is not configured. Please use receipt checkout.');
        if ($payment->receipt_path) {
            return back()->withErrors(['payment' => 'Your transfer receipt is awaiting review. Do not pay again by card.']);
        }
        $session = Http::withToken(config('services.stripe.secret'))->withHeaders(['Idempotency-Key' => 'checkout-'.$payment->reference])->asForm()->timeout(20)->post('https://api.stripe.com/v1/checkout/sessions', [
            'mode' => 'payment', 'client_reference_id' => $payment->reference, 'success_url' => route('checkout.show', $payment), 'cancel_url' => route('checkout.show', $payment),
            'line_items' => [['price_data' => ['currency' => strtolower($payment->currency), 'unit_amount' => (int) round($payment->amount * 100), 'product_data' => ['name' => $payment->course?->title ?? 'FutureGenius membership']], 'quantity' => 1]],
            'metadata' => ['reference' => $payment->reference],
        ])->throw()->json();
        $payment->update(['provider' => 'stripe', 'gateway_session_id' => $session['id']]);

        return redirect()->away($session['url']);
    }

    public function webhook(Request $request): JsonResponse
    {
        $secret = config('services.stripe.webhook_secret');
        abort_unless($secret, 503);
        $parts = [];
        foreach (explode(',', (string) $request->header('Stripe-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $parts[$key][] = $value;
        }
        $timestamp = $parts['t'][0] ?? '0';
        abort_unless(ctype_digit($timestamp) && abs(time() - (int) $timestamp) <= 300, 400);
        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        abort_unless(collect($parts['v1'] ?? [])->contains(fn ($signature) => hash_equals($expected, $signature)), 400);
        $event = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if (in_array($event['type'] ?? '', ['checkout.session.completed', 'checkout.session.async_payment_succeeded'])) {
            $session = $event['data']['object'];
            $payment = Payment::where('gateway_session_id', $session['id'])->where('provider', 'stripe')->first();
            if ($payment && ($session['payment_status'] ?? '') === 'paid') {
                abort_unless(($session['amount_total'] ?? -1) === (int) round($payment->amount * 100) && strtolower($payment->currency) === $session['currency'], 400);
                $this->fulfill($payment);
            }
        }

        return response()->json(['received' => true]);
    }
}
