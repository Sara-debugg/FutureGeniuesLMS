@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">MY LEARNING SPACE</p>
        <h1>Hello, {{ Str::of(auth()->user()->name)->explode(' ')->first() }}! <span style="font-size:.8em">✦</span></h1>
        <p class="muted">Your next small win is waiting.</p>
        <div class="metric-grid" style="margin:28px 0">
            <div class="metric"><b>{{ $enrollments->count() }}</b><span class="muted">Courses enrolled</span></div>
            <div class="metric"><b>{{ round($enrollments->avg('progress') ?? 0) }}%</b><span class="muted">Average
                    progress</span></div>
            <div class="metric"><b>{{ auth()->user()->points }}</b><span class="muted">Creator points</span></div>
            <div class="metric"><b>{{ $enrollments->whereNotNull('completed_at')->count() }}</b><span class="muted">Courses
                    completed</span></div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:15px">
            <h2>Keep learning</h2><a class="button button-small" href="{{ route('learning.index') }}">My learning space</a>
        </div>
        <div class="card-grid">
            @forelse($enrollments as $enrollment)
                <article class="card"><span class="badge">{{ $enrollment->course->level }}</span>
                    <h3 style="margin-top:12px">{{ $enrollment->course->title }}</h3>
                    <p class="muted">{{ $enrollment->course->lessons->count() }} lessons ·
                        {{ $enrollment->course->quizzes->count() }} quizzes</p>
                    <div class="progress-track">
                        <div class="progress-fill" style="width:{{ $enrollment->progress }}%"></div>
                    </div>
                    <p style="font-weight:700">{{ $enrollment->progress }}% complete</p><a class="button button-small"
                        href="{{ route('learning.index') }}">Continue</a>
            </article>@empty <div class="empty" style="grid-column:1/-1">
                    <h3>Your learning adventure begins here</h3>
                    <p>Explore courses and enroll in your first project.</p><a class="button"
                        href="{{ route('courses') }}">Explore courses</a>
                </div>
            @endforelse
        </div>
    </section>
@endsection
