@extends('layouts.app')
@section('content')<section class="page">
        <p class="crumb"><a href="{{ route('studio.courses') }}">Course builder</a> / {{ $course->title }}</p>
        <h1>Build {{ $course->title }}</h1>
        <nav class="builder-tabs" aria-label="Course builder sections">
            <a class="builder-tab" href="#course-details-panel" data-builder-tab>Course details</a>
            <a class="builder-tab" href="#course-lessons-panel" data-builder-tab>Lessons ({{ $course->lessons->count() }})</a>
            <a class="builder-tab" href="#course-quizzes-panel" data-builder-tab>Quizzes
                ({{ $course->quizzes->count() }})</a>
        </nav>
        <div class="course-builder-layout" data-builder="{{ $course->id }}">
            <section id="course-details-panel" data-builder-panel aria-label="Course details">
                <form class="card" method="post" action="{{ route('studio.courses.update', $course) }}">@csrf
                    @method('PUT')<h2>Course details</h2><label class="form-label">Title</label><input
                        class="form-control" name="title" value="{{ $course->title }}" required><label
                        class="form-label">Description</label>
                    <textarea name="description" required>{{ $course->description }}</textarea>
                    <div class="form-grid">
                        <div><label class="form-label">Category</label><select name="category">
                                @foreach (['Coding', 'Robotics', 'AI', 'Web Design'] as $option)
                                    <option @selected($course->category === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label class="form-label">Level</label><select name="level">
                                @foreach (['Beginner', 'Intermediate', 'Advanced'] as $option)
                                    <option @selected($course->level === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label class="form-label">Age group</label><input class="form-control" name="age_group"
                                value="{{ $course->age_group }}" required></div>
                        <div><label class="form-label">Duration weeks</label><input class="form-control" type="number"
                                name="duration_weeks" value="{{ $course->duration_weeks }}" min="1" required></div>
                        <div><label class="form-label">Price PKR</label><input class="form-control" type="number"
                                name="price" value="{{ $course->price }}" min="0" required></div>
                        <div><label class="form-label">Thumbnail URL</label><input class="form-control" name="thumbnail"
                                value="{{ $course->thumbnail }}"></div>
                    </div><label class="form-label">Learning outcomes</label>
                    <textarea name="learning_outcomes">{{ $course->learning_outcomes }}</textarea><label style="display:flex;gap:8px;align-items:center;margin:12px 0"><input
                            type="checkbox" name="is_published" value="1" @checked($course->is_published)>
                        Published</label><label style="display:flex;gap:8px;align-items:center;margin:12px 0"><input
                            type="checkbox" name="is_featured" value="1" @checked($course->is_featured)> Feature on
                        homepage</label><button class="button">Save details</button>
                </form>
                <form method="post" action="{{ route('studio.courses.delete', $course) }}" style="margin-top:13px"
                    onsubmit="return confirm('Delete this course and all its lessons?')">@csrf @method('DELETE')<button
                        class="button button-danger button-small">Delete course</button></form>
            </section>
            <div class="builder-content">
                <section class="card" id="course-lessons-panel" data-builder-panel aria-label="Lessons">
                    <h2>Lessons</h2>
                    @forelse($course->lessons as $lesson)
                        <div class="mini-row"><span
                                class="mini-icon">{{ $lesson->type === 'live' ? '◉' : '▶' }}</span><span
                                style="flex:1"><b>{{ $lesson->title }}</b><br><small
                                    class="muted">{{ ucfirst($lesson->type) }} · {{ $lesson->duration_minutes }}
                                    min</small></span>
                            <form method="post" action="{{ route('studio.lessons.delete', [$course, $lesson]) }}">@csrf
                                @method('DELETE')<button class="button button-danger button-small">Remove</button></form>
                    </div>@empty <p class="muted">Add the first lesson below.</p>
                    @endforelse
                    @foreach ($course->lessons as $lesson)
                        <details class="card" style="padding:15px;margin:12px 0">
                            <summary>Edit lecture: {{ $lesson->title }}</summary>
                            <form method="post" action="{{ route('studio.lessons.update', [$course, $lesson]) }}"
                                style="margin-top:15px">@csrf @method('put')<label class="form-label">Title</label><input
                                    class="form-control" name="title" value="{{ $lesson->title }}" required><label
                                    class="form-label">Type</label><select name="type">
                                    @foreach (['video', 'article', 'live', 'scorm'] as $type)
                                        <option value="{{ $type }}" @selected($lesson->type === $type)>
                                            {{ ucfirst($type) }}</option>
                                    @endforeach
                                </select><label class="form-label">Learning section</label><select name="learning_section">
                                    @foreach (\App\Models\Lesson::SECTION_LABELS as $key => $label)
                                        @if ($key !== 'quizzes')
                                            <option value="{{ $key }}" @selected($lesson->learning_section === $key)>
                                                {{ $label }}</option>
                                        @endif
                                    @endforeach
                                </select><label class="form-label">Video/resource URL (HTTPS)</label><input
                                    class="form-control" type="url" name="external_url"
                                    value="{{ $lesson->external_url }}"><label class="form-label">Original video
                                    creator</label><input class="form-control" name="video_creator"
                                    value="{{ $lesson->video_creator }}"><label class="form-label">Suggested study
                                    minutes</label><input class="form-control" type="number" name="duration_minutes"
                                    value="{{ $lesson->duration_minutes }}" min="1" max="600"
                                    required><label class="form-label">Notes</label>
                                <div class="form-grid">
                                    <div><label class="form-label">Video start (seconds)</label><input
                                            class="form-control" type="number" name="video_start_seconds"
                                            value="{{ $lesson->video_start_seconds }}" min="0" required></div>
                                    <div><label class="form-label">Video end (seconds, optional)</label><input
                                            class="form-control" type="number" name="video_end_seconds"
                                            value="{{ $lesson->video_end_seconds }}" min="1"></div>
                                </div>
                                <p class="muted">Set an end time to play a short segment; maximum segment length is 10
                                    minutes.</p>
                                <textarea name="content">{{ $lesson->content }}</textarea><label><input type="checkbox" name="is_preview" value="1"
                                        @checked($lesson->is_preview)> Allow preview</label><button
                                    class="button button-small">Save lecture</button>
                            </form>
                        </details>
                        <details class="package-upload">
                            <summary>Interactive package: {{ $lesson->title }}</summary>
                            <form method="post" enctype="multipart/form-data"
                                action="{{ route('package.upload', [$course, $lesson]) }}" style="margin:15px 0">
                                @csrf<label class="form-label">SCORM 1.2 ZIP for {{ $lesson->title }} (max 20
                                    MB)</label><input class="form-control" type="file" name="package" accept=".zip"
                                    required><button class="button button-small">Upload interactive package</button></form>
                        </details>
                    @endforeach
                    <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
                    <form method="post" action="{{ route('studio.lessons.store', $course) }}">@csrf<h3>Add lesson</h3>
                        <label class="form-label">Title</label><input class="form-control" name="title" required>
                        <div class="form-grid">
                            <div><label class="form-label">Type</label><select name="type">
                                    <option value="video">Video</option>
                                    <option value="live">Live class</option>
                                    <option value="article">Article</option>
                                    <option value="scorm">SCORM package</option>
                                </select></div>
                            <div><label class="form-label">Minutes</label><input class="form-control" type="number"
                                    name="duration_minutes" value="20" min="1" required></div>
                        </div><label class="form-label">Learning section</label><select name="learning_section">
                            <option value="">Automatic from lesson type</option>
                            @foreach (\App\Models\Lesson::SECTION_LABELS as $key => $label)
                                @if ($key !== 'quizzes')
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endif
                            @endforeach
                        </select><label class="form-label">Original video creator</label><input class="form-control"
                            name="video_creator">
                        <label class="form-label">External URL <small class="muted">(optional)</small></label><input
                            class="form-control" type="url" name="external_url"><label class="form-label">Lesson
                            instructions</label>
                        <div class="form-grid">
                            <div><label class="form-label">Video start (seconds)</label><input class="form-control"
                                    type="number" name="video_start_seconds" value="0" min="0"></div>
                            <div><label class="form-label">Video end (seconds)</label><input class="form-control"
                                    type="number" name="video_end_seconds" min="1"
                                    placeholder="480 for an 8-minute clip"></div>
                        </div>
                        <textarea name="content"></textarea><label
                            style="display:flex;gap:8px;align-items:center;margin:10px 0"><input type="checkbox"
                                value="1" name="is_preview"> Make preview available</label><button
                            class="button button-small">Add lesson</button>
                    </form>
                </section>
                <section class="card" id="course-quizzes-panel" data-builder-panel aria-label="Quizzes">
                    <h2>Quiz builder</h2>
                    @forelse($course->quizzes as $quiz)
                        <div style="padding:12px 0;border-bottom:1px solid var(--line)"><b>{{ $quiz->title }}</b><small
                                class="muted"> · {{ $quiz->questions->count() }} question(s), pass
                                {{ $quiz->passing_score }}%</small>
                            <details class="question-builder">
                                <summary>Add a question to {{ $quiz->title }}</summary>
                                <form method="post" action="{{ route('studio.questions.store', [$course, $quiz]) }}"
                                    style="margin-top:12px">@csrf<label class="form-label">Question type</label><select
                                        name="type">
                                        <option value="mcq">Multiple choice</option>
                                        <option value="subjective">Written answer (reviewed)</option>
                                        <option value="coding">Coding answer (reviewed)</option>
                                    </select><label class="form-label">New question</label><input class="form-control"
                                        name="question" required>
                                    <div class="form-grid">
                                        @foreach (['a', 'b', 'c', 'd'] as $key)
                                            <div><label class="form-label">Option {{ strtoupper($key) }}</label><input
                                                    class="form-control" name="option_{{ $key }}"></div>
                                        @endforeach
                                    </div>
                                    <label class="form-label">Correct option</label><select name="answer">
                                        <option value="a">A</option>
                                        <option value="b">B</option>
                                        <option value="c">C</option>
                                        <option value="d">D</option>
                                    </select><button class="button button-small">Add question</button>
                                </form>
                            </details>
                    </div>@empty <p class="muted">Create a quiz to check understanding.</p>
                    @endforelse
                    <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
                    <form method="post" action="{{ route('studio.quizzes.store', $course) }}">@csrf<label
                            class="form-label">Quiz title</label><input class="form-control" name="title"
                            required><label class="form-label">Pass score (%)</label><input class="form-control"
                            type="number" name="passing_score" value="60" min="1" max="100"
                            required><button class="button button-small">Create quiz</button></form>
                </section>
            </div>
        </div>
    </section>
    <script>
        (() => {
            const builder = document.querySelector('[data-builder]');
            const tabs = [...document.querySelectorAll('[data-builder-tab]')];
            if (!builder || !tabs.length) return;
            const key = `futuregenius-builder-${builder.dataset.builder}`;

            function activate(id) {
                if (!tabs.some(tab => tab.hash === id)) id = tabs[0].hash;
                builder.querySelectorAll('[data-builder-panel]').forEach(panel => panel.hidden = `#${panel.id}` !== id);
                tabs.forEach(tab => {
                    tab.classList.toggle('active', tab.hash === id);
                    if (tab.hash === id) tab.setAttribute('aria-current', 'location');
                    else tab.removeAttribute('aria-current');
                });
                try {
                    sessionStorage.setItem(key, id);
                } catch {}
            }
            let saved = '';
            try {
                saved = sessionStorage.getItem(key);
            } catch {}
            activate(location.hash || saved);
            tabs.forEach(tab => tab.addEventListener('click', () => activate(tab.hash)));
            window.addEventListener('hashchange', () => activate(location.hash));
        })();
    </script>
@endsection
