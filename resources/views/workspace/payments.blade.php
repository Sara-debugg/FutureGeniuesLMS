@extends('layouts.app')
@section('content')
    <section class="page">
        <h1>Payments & memberships</h1>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Member / invoice</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>{{ $payment->user?->name }}<p class="muted">{{ $payment->reference }} ·
                                    {{ $payment->provider }}</p>
                            </td>
                            <td>PKR {{ number_format($payment->amount) }}</td>
                            <td>{{ $payment->status }}</td>
                            <td><a href="{{ route('checkout.show', $payment) }}">View invoice</a>
                                @if ($payment->receipt_path)
                                    <p><a href="{{ route('payments.receipt', $payment) }}">Receipt</a> ·
                                        {{ $payment->transaction_reference }}</p>
                                    @if (auth()->user()->isAdmin() &&
                                            $payment->status === 'pending' &&
                                            in_array($payment->provider, ['jazzcash', 'easypaisa']))
                                        <form method="post" action="{{ route('payments.approve', $payment) }}">@csrf<button
                                                class="button button-small">Approve verified payment</button></form>
                                        <details>
                                            <summary>Return receipt for correction</summary>
                                            <form method="post" action="{{ route('payments.reject', $payment) }}">@csrf
                                                <label class="form-label">Explain the issue
                                                    <textarea name="review_note" required minlength="10" maxlength="2000"></textarea>
                                                </label>
                                                <button class="button button-outline button-small">Reject receipt with
                                                    feedback</button>
                                            </form>
                                        </details>
                                    @endif
                                @endif
                            </td>
                    </tr>@empty<tr>
                            <td colspan="4">No payments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $payments->links() }}<h2 style="margin-top:30px">Your memberships</h2>
        @forelse($subscriptions as $subscription)
            <article class="card">
                <h3>{{ $subscription->plan->name }}</h3>
                <p>{{ $subscription->ends_at->isPast() ? 'Expired' : ucfirst($subscription->status) }} ·
                    {{ $subscription->billing_cycle }} · until {{ $subscription->ends_at->format('d M Y') }}</p>
        </article>@empty<p class="muted">No membership purchased yet.</p>
        @endforelse
    </section>
@endsection
