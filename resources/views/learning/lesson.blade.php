@extends('layouts.app')
@section('content')
    @include('learning.section-nav', ['activeSection' => $lesson->learning_section])
    <div class="learning-layout">
        <aside class="learning-sidebar"><a href="{{ route('learning.index') }}">← My learning</a>
            <p class="section-eyebrow" style="margin-top:20px">{{ $course->title }}</p>
            <div class="progress-track">
                <div class="progress-fill" style="width:{{ $progress }}%"></div>
            </div>
            <p class="muted" style="font-size:.82rem">{{ $progress }}% complete</p>
            <h3>{{ \App\Models\Lesson::SECTION_LABELS[$lesson->learning_section] }}</h3>
            @foreach ($course->lessons->where('learning_section', $lesson->learning_section) as $item)
                <a class="{{ $item->id === $lesson->id ? 'active' : '' }}"
                    href="{{ route('learning.lesson', [$course, $item]) }}"><span>{{ $item->id === $lesson->id ? '▶' : '○' }}</span><span>{{ $item->title }}</span></a>
            @endforeach
            <a href="{{ route('learning.section', [$course, $lesson->learning_section]) }}">← Section overview</a>
        </aside>
        <article class="lesson-content">
            <p class="section-eyebrow">{{ ucfirst($lesson->type) }} LESSON · {{ $lesson->duration_minutes }} STUDY MINUTES
            </p>
            <h1 style="font-size:clamp(2rem,4vw,3.4rem)">{{ $lesson->title }}</h1>
            @if ($lesson->type === 'video' && $lesson->video_end_seconds)
                <p class="badge">SHORT LESSON · up to
                    {{ round(($lesson->video_end_seconds - $lesson->video_start_seconds) / 60, 1) }} minutes</p>
                <p class="muted">One short video segment, then practise the activity below.</p>
            @endif
            @if ($package)
                <iframe id="scorm-player" title="Interactive course package" sandbox="allow-scripts"
                    src="{{ $package['url'] }}"
                    style="width:100%;height:620px;border:1px solid var(--line);border-radius:16px"></iframe>
                <p id="scorm-save-status" class="muted" aria-live="polite">Interactive progress will save when the activity
                    commits.</p>
                <script>
                    window.addEventListener('message', async event => {
                        if (event.source !== document.querySelector('#scorm-player').contentWindow || event.data?.type !==
                            'futuregenius-scorm') return;
                        const status = document.querySelector('#scorm-save-status');
                        try {
                            const response = await fetch(@json(route('package.statement', [$course, $lesson])), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify({
                                    status: event.data.status,
                                    state: event.data.state
                                })
                            });
                            status.textContent = response.ok ? 'Progress saved.' :
                                'Progress could not save. Refresh and try again.';
                        } catch {
                            status.textContent = 'Connection lost. Please retry the activity.';
                        }
                    });
                </script>
            @endif
            @if ($lesson->type === 'video' && $videoUrl)
                @if ($lesson->video_creator)
                    <p class="muted">External lecture by {{ $lesson->video_creator }}. Original creator retains ownership.
                    </p>
                @endif
                <iframe id="lecture-player" title="{{ $lesson->title }} video" src="{{ $videoUrl }}"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                    allowfullscreen referrerpolicy="strict-origin-when-cross-origin"
                    style="width:100%;aspect-ratio:16/9;min-height:200px;border:0;border-radius:16px"></iframe>
                <div class="video-help">
                    <p id="video-status" role="status">Press Play to start. If playback is blocked, use Open lesson
                        resource below or retry the player.</p><button class="button button-small button-outline"
                        type="button" id="retry-video">Reload video</button>
                </div>
                <script>
                    document.querySelector('#retry-video').addEventListener('click', () => {
                        const iframe = document.querySelector('#lecture-player');
                        iframe.src = iframe.src;
                        document.querySelector('#video-status').textContent = 'Player reloaded. Press Play to start.';
                    });
                    window.onYouTubeIframeAPIReady = () => {
                        new YT.Player('lecture-player', {
                            events: {
                                onReady: () => {
                                    document.querySelector('#video-status').textContent =
                                        'Video ready. Press Play to start.';
                                },
                                onStateChange: event => {
                                    if (event.data === 1) document.querySelector('#video-status').textContent =
                                        'Video playing.';
                                },
                                onError: event => {
                                    const reason = [101, 150].includes(event.data) ?
                                        'The creator has disabled embedded playback.' : event.data === 100 ?
                                        'This video is unavailable or private.' : event.data === 153 ?
                                        'The browser did not send the identification required by YouTube.' :
                                        'The browser could not play this video.';
                                    document.querySelector('#video-status').textContent =
                                        `${reason} Open lesson resource below to watch on the original site, or contact your instructor.`;
                                }
                            }
                        });
                    };
                </script>
                <script src="https://www.youtube.com/iframe_api" async></script>
            @elseif ($lesson->type === 'video' && $directVideoUrl)
                <video controls playsinline preload="metadata" style="width:100%;aspect-ratio:16/9;border-radius:16px"
                    src="{{ $directVideoUrl }}">Your browser cannot play this video. Open the lesson resource
                    below.</video>
            @elseif ($lesson->type === 'video')
                <p class="video-help" role="status">
                    {{ $lesson->external_url ? 'This resource is not an embeddable YouTube or MP4/WebM source. Open the lesson resource below.' : 'Your instructor has not attached a video source yet. Please contact them or choose another lecture.' }}
                </p>
            @endif
            @if ($lesson->external_url)
                <p><a class="button button-outline" target="_blank" rel="noopener" href="{{ $lesson->external_url }}">Open
                        lesson resource ↗</a></p>
            @endif
            <div class="card" style="white-space:pre-line">
                {{ $lesson->content ?: 'Your instructor will add lesson notes and activities here.' }}</div>
            @if ($completed)
                <p class="status" style="margin-top:22px">✓ Lesson completed</p>
            @else
                <form method="post" action="{{ route('learning.complete', [$course, $lesson]) }}" style="margin-top:25px">
                    @csrf<button class="button">Mark lesson complete ✓</button></form>
            @endif
        </article>
</div>@endsection
