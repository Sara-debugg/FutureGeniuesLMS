@extends('layouts.app')
@section('content')
    <section class="course-hero">
        <div class="page" style="padding-top:0;padding-bottom:0">
            <p class="crumb"><a href="{{ route('courses') }}">Courses</a> / {{ $course->category }}</p>
            <div class="course-summary">
                <div><span class="badge">{{ $course->level }}</span>
                    <h1>{{ $course->title }}</h1>
                    <p style="font-size:1.1rem;color:var(--muted)">{{ $course->description }}</p>
                    <div class="course-meta"><span>◷ {{ $course->duration_weeks }} weeks</span><span>◉
                            {{ $course->age_group }}</span><span>♙ {{ $course->lessons->count() }} lessons</span></div>
                </div>
                <aside class="summary-card"><span class="badge">{{ $course->category }}</span>
                    <h3 style="margin-top:14px">Learn with {{ $course->instructor?->name ?? 'FutureGenius mentors' }}</h3>
                    <p class="muted">
                        {{ $course->price == 0 ? 'Free access for every young creator.' : 'One-time course access.' }}</p>
                    @auth @if ($enrollment)
                        <a class="button" style="width:100%" href="{{ route('learning.index') }}">Continue learning</a>
                    @elseif(auth()->user()->role === 'student')
                        <form method="post" action="{{ route('courses.enroll', $course) }}">@csrf<button class="button"
                                style="width:100%">{{ $course->price == 0 ? 'Enroll for free' : 'Unlock for PKR ' . number_format($course->price) }}</button>
                        </form>
                    @else
                        <p class="muted">Sign in with a student account to enroll.</p>
                    @endif
                @else
                <a class="button" style="width:100%" href="{{ route('login') }}">Log in to enroll</a>@endauth
            </aside>
        </div>
    </div>
</section>
<section class="page">
    <div class="two-col" style="align-items:start">
        <div>
            <h2>What they will create</h2>
            <p class="muted">
                {{ $course->learning_outcomes ?: 'Build confidence with practical projects, creative challenges and foundational digital skills.' }}
            </p>
            <h2 style="margin-top:40px">Course journey</h2>
            <div class="outline">
                @forelse($course->lessons as $lesson)
                    <div class="outline-row"><span class="outline-number">{{ $loop->iteration }}</span>
                        <div><b>{{ $lesson->title }}</b><br><small class="muted">{{ ucfirst($lesson->type) }} ·
                                {{ $lesson->duration_minutes }} min
                                {{ $lesson->is_preview ? '· Preview available' : '' }}</small></div>
                </div>@empty <div class="outline-row">Lessons will be added by the instructor shortly.</div>
                @endforelse
            </div>
        </div>
        <aside>
            <div class="card">
                <h3>Includes</h3>
                <p>✓ Guided project lessons</p>
                <p>✓ Learning progress dashboard</p>
                <p>✓ Quiz and achievement points</p>
                <p>✓ Parent visibility</p>
            </div>
            @if ($course->quizzes->count())
                <div class="card" style="margin-top:16px">
                    <h3>Knowledge checks</h3>
                    @foreach ($course->quizzes as $quiz)
                        <p class="muted">{{ $quiz->title }} · Pass at {{ $quiz->passing_score }}%</p>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
</section>
@endsection
