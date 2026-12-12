@extends('layouts.app')
@section('content')
    @include('learning.section-nav', ['activeSection' => 'quizzes'])
    <section class="page" style="max-width:860px">
        <p class="crumb"><a href="{{ route('learning.index') }}">My learning</a> / {{ $course->title }}</p><span
            class="badge">KNOWLEDGE CHECK</span>
        <h1>{{ $quiz->title }}</h1>
        <p class="muted">Pass score: {{ $quiz->passing_score }}%. Your first pass earns 25 points. Written and coding
            answers are reviewed by your instructor.</p>
        <form class="card" method="post" action="{{ route('learning.quiz.submit', [$course, $quiz]) }}">@csrf @forelse($quiz->questions as $question)
                <fieldset style="border:0;padding:0;margin:0 0 28px">
                    <legend style="font:700 1.1rem Outfit;margin-bottom:10px">{{ $loop->iteration }}.
                        {{ $question->question }}</legend>
                    @if ($question->type !== 'mcq')
                        <textarea name="answers[{{ $question->id }}]" required maxlength="20000"
                            placeholder="{{ $question->type === 'coding' ? 'Write your source code here' : 'Write your answer here' }}"
                            style="min-height:180px"></textarea>
                    @endif
                    @foreach ($question->options ?? [] as $key => $option)
                        <label class="quiz-option"><input type="radio" name="answers[{{ $question->id }}]"
                                value="{{ $key }}" required><span>{{ $option }}</span></label>
                    @endforeach
                </fieldset>
            @empty <p>No questions have been added yet.</p>
                @endforelse @if ($quiz->questions->count())
                    <button class="button">Submit answers</button>
                @endif
        </form>
        @if ($attempts->count())
            <h2 style="margin-top:35px">Your attempts</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Score</th>
                            <th>Result</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attempts as $attempt)
                            <tr>
                                <td>{{ $attempt->needs_review ? 'Awaiting review' : $attempt->score . '%' }}<p>
                                        {{ $attempt->feedback }}</p>
                                </td>
                                <td><span
                                        class="status {{ $attempt->passed ? '' : 'draft' }}">{{ $attempt->needs_review ? 'Awaiting review' : ($attempt->passed ? 'Passed' : 'Try again') }}</span>
                                </td>
                                <td>{{ $attempt->submitted_at?->format('M d, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
</section>@endsection
