@extends('layouts.app')
@section('content')
    <section class="page" style="max-width:800px">
        <p class="section-eyebrow">SECURE CHECKOUT</p>
        <h1>{{ $payment->course?->title ?? 'Membership' }}</h1>
        <div class="card">
            <h2>PKR {{ number_format($payment->amount, 2) }}</h2>
            <p>Invoice {{ $payment->reference }}</p>
            <p class="status">{{ ucfirst($payment->status) }}</p>
            @if ($payment->review_note)
                <p role="alert">Review feedback: {{ $payment->review_note }}</p>
            @endif
            @if (auth()->id() === $payment->user_id &&
                    in_array($payment->status, ['pending', 'failed']) &&
                    !$payment->gateway_session_id)
                @if ($payment->receipt_path)
                    <p class="muted">Receipt submitted. You may correct it below; do not make another payment while review
                        is pending.</p>
                @endif
                <p style="white-space:pre-wrap">{{ config('services.payments.instructions') }}</p>
                <form method="post" enctype="multipart/form-data" action="{{ route('checkout.receipt', $payment) }}">
                    @csrf<label class="form-label">Payment method</label><select name="provider">
                        <option value="jazzcash">JazzCash transfer</option>
                        <option value="easypaisa">Easypaisa transfer</option>
                    </select><label class="form-label">Transaction reference</label><input class="form-control"
                        name="transaction_reference" required><label class="form-label">Receipt (PDF or image, max 5
                        MB)</label><input class="form-control" type="file" name="receipt" required
                        accept=".pdf,.jpg,.jpeg,.png"><button class="button">Submit receipt for verification</button></form>
                @if (config('services.stripe.secret') && !$payment->receipt_path && $payment->status === 'pending')
                    <form method="post" action="{{ route('checkout.stripe', $payment) }}" style="margin-top:25px">
                        @csrf<button class="button button-outline">Pay with card via Stripe</button></form>
                @endif
                <p class="muted">
                Course or membership access activates only after payment confirmation.</p>@else<a class="button"
                    href="{{ route('dashboard') }}">Return to dashboard</a>
            @endif
        </div>
        @if ($reviews->isNotEmpty())
            <article class="card" style="margin-top:24px">
                <h2>Payment review history</h2>
                @foreach ($reviews as $review)
                    <p><strong>{{ ucfirst($review->decision) }}</strong> ·
                        {{ $review->created_at }}<br>{{ $review->note }}<br><span class="muted">Reference:
                            {{ $review->transaction_reference }}</span></p>
                @endforeach
            </article>
        @endif
    </section>
@endsection
