@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">LEARNING WORKSPACE</p>
        <h1>Projects & classes</h1>
        <p class="muted">Submit your work, receive feedback and keep track of upcoming sessions.</p>
        @if (in_array(auth()->user()->role, ['admin', 'instructor']))
            <div class="form-grid">
                <form class="card" method="post" action="{{ route('workspace.assignments.store') }}">
                    @csrf
                    <h2>Create assignment</h2>
                    <label class="form-label">Course</label>
                    <select name="course_id" required>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                        @endforeach
                    </select>
                    <label class="form-label">Title</label><input class="form-control" name="title" required
                        maxlength="180">
                    <label class="form-label">Assessment type</label><select name="type">
                        <option value="project">Project</option>
                        <option value="subjective">Written answer</option>
                        <option value="coding">Coding challenge (instructor reviewed)</option>
                    </select>
                    <label class="form-label">Instructions</label>
                    <textarea name="instructions" required></textarea>
                    <div class="form-grid">
                        <div><label class="form-label">Maximum score</label><input class="form-control" name="max_score"
                                type="number" min="1" max="1000" value="100" required></div>
                        <div><label class="form-label">Deadline ({{ config('app.timezone') }})</label><input
                                class="form-control" name="due_at" type="datetime-local"></div>
                    </div>
                    <button class="button">Publish assignment</button>
                </form>
                <form class="card" method="post" action="{{ route('workspace.sessions.store') }}">
                    @csrf
                    <h2>Schedule a class</h2>
                    <label class="form-label">Course</label><select name="course_id" required>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                        @endforeach
                    </select>
                    <label class="form-label">Title</label><input class="form-control" name="title" required>
                    <label class="form-label">Format</label><select name="mode">
                        <option value="zoom">Zoom</option>
                        <option value="teams">Microsoft Teams</option>
                        <option value="in_person">In person</option>
                    </select>
                    <label class="form-label">Meeting link (online)</label><input class="form-control" name="meeting_url"
                        type="url" placeholder="https://...">
                    <label class="form-label">Venue (in person)</label><input class="form-control" name="location">
                    <div class="form-grid">
                        <div><label class="form-label">Starts ({{ config('app.timezone') }})</label><input
                                class="form-control" name="starts_at" type="datetime-local" required></div>
                        <div><label class="form-label">Minutes</label><input class="form-control" name="duration_minutes"
                                type="number" value="60" min="5" max="600" required></div>
                    </div>
                    <button class="button">Schedule class</button>
                </form>
            </div>
        @endif
        <h2 style="margin-top:35px">Class calendar</h2>
        <div class="card-grid">
            @forelse ($sessions as $session)
                <article class="card">
                    <span class="badge">{{ str_replace('_', ' ', strtoupper($session->mode)) }}</span>
                    <h3>{{ $session->title }}</h3>
                    <p class="muted">{{ $session->course_title }}</p>
                    <p>{{ \Carbon\Carbon::parse($session->starts_at)->format('D, d M Y · h:i A') }} ·
                        {{ $session->duration_minutes }} min</p>
                    @if ($session->status === 'cancelled')
                        <p class="status">Cancelled</p>
                        <p>{{ $session->cancellation_reason }}</p>
                    @elseif ($session->meeting_url)
                        <a class="button button-small" href="{{ $session->meeting_url }}" target="_blank"
                        rel="noopener">Join class ↗</a>@else<p>{{ $session->location }}</p>
                    @endif
                    @if (in_array(auth()->user()->role, ['admin', 'instructor']))
                        <details>
                            <summary>Edit / reschedule / cancel</summary>
                            <form method="post" action="{{ route('workspace.sessions.update', $session->id) }}">
                                @csrf @method('PUT')
                                <label class="form-label">Title<input class="form-control" name="title"
                                        value="{{ $session->title }}" required maxlength="180"></label>
                                <label class="form-label">Format<select name="mode">
                                        @foreach (['zoom', 'teams', 'in_person'] as $mode)
                                            <option value="{{ $mode }}" @selected($session->mode === $mode)>
                                                {{ str_replace('_', ' ', $mode) }}</option>
                                        @endforeach
                                    </select></label>
                                <label class="form-label">Meeting URL<input class="form-control" type="url"
                                        name="meeting_url" value="{{ $session->meeting_url }}"></label>
                                <label class="form-label">Venue<input class="form-control" name="location"
                                        value="{{ $session->location }}"></label>
                                <label class="form-label">Starts ({{ config('app.timezone') }})<input class="form-control"
                                        type="datetime-local" name="starts_at"
                                        value="{{ \Carbon\Carbon::parse($session->starts_at)->format('Y-m-d\TH:i') }}"
                                        required></label>
                                <label class="form-label">Duration (minutes)<input class="form-control" type="number"
                                        name="duration_minutes" min="5" max="600"
                                        value="{{ $session->duration_minutes }}" required></label>
                                <label class="form-label">Status<select name="status">
                                        <option value="scheduled" @selected($session->status === 'scheduled')>Scheduled</option>
                                        <option value="cancelled" @selected($session->status === 'cancelled')>Cancelled</option>
                                    </select></label>
                                <label class="form-label">Cancellation reason
                                    <textarea name="cancellation_reason" maxlength="2000">{{ $session->cancellation_reason }}</textarea>
                                </label>
                                <button class="button button-small">Save class changes</button>
                            </form>
                        </details>
                        @if ($session->status !== 'cancelled')
                            <form method="post" action="{{ route('workspace.attendance', $session->id) }}">@csrf
                                <label class="form-label">Mark attendance</label><select name="user_id">
                                    @foreach ($enrollments->where('course_id', $session->course_id) as $enrollment)
                                        <option value="{{ $enrollment->user_id }}">{{ $enrollment->user->name }}</option>
                                    @endforeach
                                </select>
                                <select name="status">
                                    <option>present</option>
                                    <option>absent</option>
                                    <option>late</option>
                                </select><button class="button button-small">Save attendance</button>
                            </form>
                        @endif
                    @endif
                    @foreach ($attendance->where('training_session_id', $session->id) as $record)
                        <p class="muted">{{ $enrollments->firstWhere('user_id', $record->user_id)?->user?->name }}:
                            {{ ucfirst($record->status) }}</p>
                    @endforeach
                </article>
            @empty <p class="empty">No classes scheduled yet.</p>
            @endforelse
        </div>
        <h2 style="margin-top:35px">Assignments</h2>
        <div class="card-grid">
            @forelse ($assignments as $task)
                <article class="card" id="assignment-{{ $task->id }}"><span
                        class="badge">{{ ucfirst($task->type) }} · {{ $task->max_score }}
                        marks</span>
                    <h3>{{ $task->title }}</h3>
                    <p class="muted">{{ $task->course_title }}</p>
                    <p style="white-space:pre-wrap">{{ $task->instructions }}</p>
                    <p class="muted">Due: {{ $task->due_at ?: 'No deadline' }}</p>
                    @php($closed = $task->is_closed || ($task->due_at && now()->gt($task->due_at)))
                    @if ($closed)
                        <p class="status">Submissions closed</p>
                    @endif
                    @if (in_array(auth()->user()->role, ['admin', 'instructor']))
                        <details>
                            <summary>Edit assignment / reopen submissions</summary>
                            <form method="post" action="{{ route('workspace.assignments.update', $task->id) }}">
                                @csrf @method('PUT')
                                <label class="form-label">Title<input class="form-control" name="title"
                                        value="{{ $task->title }}" required maxlength="180"></label>
                                <label class="form-label">Instructions
                                    <textarea name="instructions" required maxlength="15000">{{ $task->instructions }}</textarea>
                                </label>
                                <label class="form-label">Deadline<input class="form-control" type="datetime-local"
                                        name="due_at"
                                        value="{{ $task->due_at ? \Carbon\Carbon::parse($task->due_at)->format('Y-m-d\TH:i') : '' }}"></label>
                                <label class="form-label">Submissions<select name="is_closed">
                                        <option value="0" @selected(!$task->is_closed)>Open (until deadline)</option>
                                        <option value="1" @selected($task->is_closed)>Closed</option>
                                    </select></label>
                                <p class="muted">Grades and submitted work are preserved. Extend a past deadline to
                                    reopen.</p>
                                <button class="button button-small">Save assignment</button>
                            </form>
                        </details>
                    @endif
                    @if (auth()->user()->role === 'student')
                        @php($work = $submissions->firstWhere('assignment_id', $task->id))
                        @if (!$work?->graded_at && !$closed)
                            <form method="post" enctype="multipart/form-data"
                                action="{{ route('workspace.submit', $task->id) }}">@csrf
                                <label class="form-label">Your answer / source code</label>
                                <textarea name="answer" required maxlength="50000"
                                    @if ($task->type === 'coding') style="font-family:monospace;min-height:220px" @endif>{{ $work?->answer }}</textarea>
                                <label class="form-label">Optional attachment (max 10 MB)</label><input
                                    class="form-control" type="file" name="file"
                                    accept=".pdf,.txt,.png,.jpg,.jpeg,.docx"><button
                                    class="button">{{ $work ? 'Update submission' : 'Submit work' }}</button>
                            </form>
                        @elseif ($work?->graded_at)
                            <p class="status">Graded: {{ $work->score }}/{{ $task->max_score }}</p>
                            <p>{{ $work->feedback }}</p>
                        @endif
                    @endif
                </article>
            @empty <p class="empty">No assignments yet.</p>
            @endforelse
        </div>
        <h2 style="margin-top:35px">Submissions & feedback</h2>
        @forelse ($submissions as $work)
            <article class="card" style="margin-bottom:18px">
                <h3>{{ $work->title }} · {{ $work->name }}</h3>
                <pre style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $work->answer }}</pre>
                @if ($work->file_path)
                    <a class="button button-outline" href="{{ route('workspace.download', $work->id) }}">Download
                        attachment</a>
                @endif
                @if (in_array(auth()->user()->role, ['admin', 'instructor']))
                    <form method="post" action="{{ route('workspace.grade', $work->id) }}">@csrf
                        <label class="form-label">Score / {{ $work->max_score }}</label><input class="form-control"
                            type="number" name="score" value="{{ $work->score }}" min="0"
                            max="{{ $work->max_score }}" required>
                        <label class="form-label">Feedback</label>
                        <textarea name="feedback" required>{{ $work->feedback }}</textarea><button class="button">Save grade</button>
                    </form>
                @else<p class="status">
                        {{ $work->graded_at ? "Score: {$work->score}/{$work->max_score}" : 'Awaiting review' }}</p>
                    <p>{{ $work->feedback }}</p>
                @endif
            </article>
        @empty <p class="empty">Submitted work will appear here.</p>
        @endforelse
    </section>
@endsection
