@extends('layouts.app')
@section('content')
    <section class="page">
        <div class="section-heading" style="text-align:center;margin:auto">
            <p class="section-eyebrow">MEMBERSHIP</p>
            <h1>More room for curiosity</h1>
            <p>Choose a flexible plan for a fuller FutureGenius learning journey.</p>
        </div>
        <div class="plan-grid">
            @foreach ($plans as $plan)
                <article class="plan {{ $loop->iteration === 2 ? 'popular' : '' }}">
                    @if ($loop->iteration === 2)
                        <span class="badge" style="position:absolute;top:-13px">MOST POPULAR</span>
                    @endif
                    <h2>
                        {{ $plan->name }}</h2>
                    <p class="muted">For families ready to keep creating.</p>
                    <div class="amount">PKR {{ number_format($plan->monthly_price) }}<small style="font:400 .9rem 'DM Sans'">
                            / month</small></div>
                    <p class="muted">or PKR {{ number_format($plan->yearly_price) }} yearly</p>
                    <ul style="padding:0">
                        @foreach ($plan->features as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    @auth @if (auth()->user()->role === 'student')
                        <form method="post" action="{{ route('plans.subscribe', $plan) }}">@csrf <select
                                name="billing_cycle" style="margin:20px 0">
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                            </select><button class="button" style="width:100%">Choose {{ $plan->name }}</button></form>
                    @else
                        <p class="muted">Student account required for a membership.</p>
                    @endif
                @else
                <a class="button" style="width:100%" href="{{ route('login') }}">Log in to choose</a>@endauth
            </article>
        @endforeach
    </div>
    <p style="text-align:center;color:var(--muted);font-size:.85rem">Pay through verified receipt checkout or card
        checkout when available. Membership starts after confirmation.</p>
</section>
@endsection
