@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">LIVE LEARNING DATA</p>
        <h1>Performance & analytics</h1>
        <a class="button button-outline" href="{{ route('workspace.reports', ['export' => 'csv']) }}">Export CSV</a>
        <div class="metric-grid" style="margin:25px 0">
            <div class="metric"><b>{{ $enrollments->count() }}</b>Enrollments</div>
            <div class="metric"><b>{{ round($enrollments->avg('progress') ?? 0) }}%</b>Average progress</div>
            <div class="metric"><b>{{ $enrollments->whereNotNull('completed_at')->count() }}</b>Completions</div>
            <div class="metric">
                <b>{{ $revenue !== null ? 'PKR ' . number_format($revenue) : round($attempts->where('needs_review', false)->avg('score') ?? 0) . '%' }}</b>{{ $revenue !== null ? 'Confirmed revenue' : 'Average quiz score' }}
            </div>
        </div>
        <h2>Course participation</h2>
        <div class="card">
            @forelse ($courses as $course)
                <p>{{ $course->title }} · {{ $course->students_count }} learners</p>
                <div class="progress-track">
                    <div class="progress-fill"
                        style="width:{{ $courses->max('students_count') ? ($course->students_count / $courses->max('students_count')) * 100 : 0 }}%">
                    </div>
            </div>@empty<p>No enrollments yet.</p>
            @endforelse
        </div>
        <h2 style="margin-top:30px">Individual learner progress</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Learner</th>
                        <th>Course</th>
                        <th>Progress</th>
                        <th>Points</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enrollments as $row)
                        <tr>
                            <td>{{ $row->user->name }}</td>
                            <td>{{ $row->course->title }}</td>
                            <td>{{ $row->progress }}%</td>
                            <td>{{ $row->user->points }}</td>
                            <td>{{ $row->completed_at ? 'Completed' : 'Learning' }}</td>
                    </tr>@empty<tr>
                            <td colspan="5">No learner activity yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <h2 style="margin-top:30px">Assessment results</h2>
        @forelse ($attempts as $attempt)
            <article class="card" style="margin-bottom:16px">
                <h3>{{ $attempt->quiz->title }} ·
                    {{ $enrollments->firstWhere('user_id', $attempt->user_id)?->user?->name }}</h3>
                <p>{{ $attempt->needs_review ? 'Awaiting instructor review' : $attempt->score . '%' }} ·
                    {{ $attempt->submitted_at?->format('d M Y') }}</p>
                @if (in_array(auth()->user()->role, ['admin', 'instructor']))
                    @foreach ($attempt->quiz->questions as $question)
                        <p><b>{{ $question->question }}</b></p>
                        <pre style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $attempt->answers[$question->id] ?? 'No answer' }}</pre>
                    @endforeach
                    @if ($attempt->needs_review)
                        <form method="post" action="{{ route('workspace.quiz.review', $attempt) }}">@csrf<label
                                class="form-label">Final percentage (all answers)</label><input class="form-control"
                                type="number" name="score" min="0" max="100" required>
                            <textarea name="feedback" placeholder="Feedback" required></textarea><button class="button">Publish result</button>
                        </form>
                    @endif
                @endif
                <p>{{ $attempt->feedback }}</p>
            </article>
        @empty<p class="empty">No quiz attempts yet.</p>
        @endforelse
    </section>
@endsection
