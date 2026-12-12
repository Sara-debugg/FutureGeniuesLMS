@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">CELEBRATE YOUR PROGRESS</p>
        <h1>Achievements</h1>
        <div class="card-grid">
            @forelse ($badges as $badge)
                <article class="card">
                    <div class="feature-icon">{{ $badge->icon }}</div>
                    <h3>{{ $badge->name }}</h3>
                    <p>{{ $badge->description }}</p>
                    <p class="muted">{{ $badge->learner }} · {{ $badge->awarded_at }}</p>
            </article>@empty<p class="empty">Complete lessons and assessments to earn badges.</p>
            @endforelse
        </div>
        <h2 style="margin-top:30px">Course certificates</h2>
        <div class="card-grid">
            @forelse ($enrollments as $enrollment)
                <article class="card">
                    <h3>{{ $enrollment->course->title }}</h3>
                    <p>{{ $enrollment->user->name }}</p><a class="button"
                        href="{{ route('workspace.certificate', $enrollment) }}">View / print certificate</a>
            </article>@empty<p class="muted">Your certificates appear when you finish a course.</p>
            @endforelse
        </div>
    </section>
@endsection
