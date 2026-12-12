@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">MY COURSES</p>
        <h1>Your creative workspace</h1>
        <p class="muted">Pick up exactly where you left off.</p>
        <div class="card-grid">
            @forelse($enrollments as $enrollment)
                <article class="course-card">
                    <div class="course-art"><small>{{ $enrollment->course->category }}</small><span>✦</span></div>
                    <div class="course-body"><span class="badge">{{ $enrollment->course->level }}</span>
                        <h3>{{ $enrollment->course->title }}</h3>
                        <p class="muted">{{ $enrollment->course->lessons->count() }} lessons ·
                            {{ $enrollment->course->quizzes->count() }} quizzes</p>
                        <div class="progress-track">
                            <div class="progress-fill" style="width:{{ $enrollment->progress }}%"></div>
                        </div>
                        <p style="font-size:.88rem"><b>{{ $enrollment->progress }}% complete</b></p>
                        @if ($enrollment->course->lessons->first())
                            <a class="button button-small"
                                href="{{ route('learning.section', [$enrollment->course, 'videos']) }}">Open
                                course</a>
                        @endif
                    </div>
            </article>@empty <div class="empty" style="grid-column:1/-1">
                    <h3>No courses yet</h3>
                    <p>Choose a course and your personal workspace will appear here.</p><a class="button"
                        href="{{ route('courses') }}">Explore courses</a>
                </div>
            @endforelse
        </div>
    </section>
@endsection
