@extends('layouts.app')
@section('content')
    <section class="page course-section-page">
        <a href="{{ route('learning.index') }}">← My learning</a>
        <p class="section-eyebrow" style="margin-top:24px">{{ $course->title }}</p>
        <h1>{{ \App\Models\Lesson::SECTION_LABELS[$section] }}</h1>
        <p class="muted">
            {{ match ($section) {'videos' => 'Watch your short lectures here. Projects and activities have their own sections.','projects' => 'Build something practical. Open a project or submit an assignment below.','labs' => 'Practise reasoning and interactive challenges in a focused workspace.','quizzes' => 'Check your understanding and view assessment results.',default => 'Read explanations and supporting material at your own pace.'} }}
        </p>
        @include('learning.section-nav', ['activeSection' => $section])
        <div class="section-lesson-grid">
            @foreach ($lessons as $item)
                <article class="card">
                    <span class="badge">{{ ucfirst($item->type) }} · {{ $item->duration_minutes }} min</span>
                    <h2>{{ $item->title }}</h2>
                    <p class="muted">{{ Str::limit($item->content, 160) }}</p>
                    <a class="button button-small"
                        href="{{ route('learning.lesson', [$course, $item]) }}">{{ $section === 'videos' ? 'Watch lecture' : ($section === 'labs' ? 'Open logic lab' : ($section === 'projects' ? 'Start project' : 'Read notes')) }}</a>
                </article>
            @endforeach
            @foreach ($assignments as $assignment)
                <article class="card"><span class="badge">Assignment · {{ $assignment->max_score }} marks</span>
                    <h2>{{ $assignment->title }}</h2>
                    <p class="muted">{{ Str::limit($assignment->instructions, 160) }}</p><a class="button button-small"
                        href="{{ route('workspace.index') }}#assignment-{{ $assignment->id }}">Open submission</a>
                </article>
            @endforeach
            @if ($section === 'quizzes')
                @foreach ($course->quizzes as $quiz)
                    <article class="card"><span class="badge">Assessment</span>
                        <h2>{{ $quiz->title }}</h2>
                        <p class="muted">Passing score: {{ $quiz->passing_score }}%</p><a class="button button-small"
                            href="{{ route('learning.quiz', [$course, $quiz]) }}">Open quiz</a>
                    </article>
                @endforeach
            @endif
        </div>
        @if ($lessons->isEmpty() && $assignments->isEmpty() && ($section !== 'quizzes' || $course->quizzes->isEmpty()))
            <p class="empty">Your instructor has not added content to this section yet.</p>
        @endif
    </section>
@endsection
