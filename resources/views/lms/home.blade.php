@extends('layouts.app')
@section('content')
    <section class="hero">
        <div class="hero-content">
            <p class="section-eyebrow" style="color:#ffd875">STEM • CODING • AI FOR KIDS</p>
            <h1>Learning today.<br><em>Creating tomorrow.</em></h1>
            <p>FutureGenius gives young learners the confidence to code, invent and solve real problems through live classes
                and playful projects.</p>
            <div class="hero-actions"><a class="button button-light" href="{{ route('courses') }}">Explore courses
                    <span>→</span></a><a class="button button-outline" style="border-color:#ffffff66;color:white"
                    href="{{ route('register') }}">Start for free</a></div>
            <div class="hero-trust"><span><b>✓</b> Parent-friendly progress tracking</span><span><b>✓</b> Live mentor
                    support</span></div>
        </div>
        <div class="orbital-card"><span class="badge">TODAY'S MISSION</span>
            <h3>Build a weather bot</h3>
            <p class="muted">Use Python to make your first smart assistant.</p>
            <div class="mini-row"><span class="mini-icon">◉</span><span><b>24 min</b><br><small class="muted">Creative
                        coding</small></span></div>
            <div class="mini-row"><span class="mini-icon">★</span><span><b>+50 points</b><br><small class="muted">Complete
                        challenge</small></span></div>
        </div>
    </section>
    <section class="stats-bar">
        @foreach ($stats as $label => $value)
            <div>
                <div class="stat-number">{{ number_format($value) }}+</div>
                <div class="stat-label">{{ ucfirst($label) }}</div>
            </div>
        @endforeach
    </section>
    <section class="page">
        <div class="section-heading">
            <p class="section-eyebrow">LEARN BY MAKING</p>
            <h2>Find the spark that gets them building</h2>
            <p>Every course blends exciting projects, mentor feedback and the joy of discovering what is possible.</p>
        </div>
        <div class="card-grid">
            @forelse($courses as $index=>$course)
                <article class="course-card">
                    <div class="course-art {{ ['', 'robot', 'ai', 'web'][$index % 4] }}">
                        <small>{{ $course->category }}</small><span>{{ ['⌘', '🤖', '✦', '⌁'][$index % 4] }}</span>
                    </div>
                    <div class="course-body"><span class="badge">{{ $course->level }}</span>
                        <h3>{{ $course->title }}</h3>
                        <p class="muted">{{ Str::limit($course->description, 100) }}</p>
                        <div class="course-meta"><span>◷ {{ $course->duration_weeks }} weeks</span><span>◉
                                {{ $course->age_group }}</span></div>
                        <div class="course-footer"><span
                                class="price {{ $course->price == 0 ? 'free' : '' }}">{{ $course->price == 0 ? 'Free' : 'PKR ' . number_format($course->price) }}</span><a
                                class="button button-small" href="{{ route('courses.show', $course) }}">View course</a>
                        </div>
                    </div>
            </article>@empty <div class="empty">Courses are being prepared. Please check back shortly.</div>
            @endforelse
        </div>
        <p style="text-align:center;margin-top:30px"><a class="button button-outline" href="{{ route('courses') }}">See all
                courses</a></p>
    </section>
    <section class="page" style="padding-top:15px">
        <div class="section-heading">
            <p class="section-eyebrow">BUILT FOR BRAVE THINKERS</p>
            <h2>A better way to grow digital confidence</h2>
        </div>
        <div class="features">
            <div class="feature-card">
                <div class="feature-icon">⚗</div>
                <h3>Project-first learning</h3>
                <p class="muted">Children build things they are proud to show, not just watch lessons.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">⌁</div>
                <h3>Guidance that feels human</h3>
                <p class="muted">Supportive mentors keep every learner moving forward at the right pace.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">♙</div>
                <h3>Progress you can see</h3>
                <p class="muted">Parents see course activity, achievements and growing confidence.</p>
            </div>
        </div>
    </section>
    <section class="page">
        <div class="two-col">
            <div class="soft-panel">
                <p class="section-eyebrow">FOR PARENTS</p>
                <h2>Stay close to every bright moment</h2>
                <p class="muted">Your Parent Portal turns progress into clear, encouraging conversations at home.</p>
                <ul>
                    <li>Track course progress in real time</li>
                    <li>Celebrate quiz scores and points</li>
                    <li>See what your child is creating</li>
                </ul><a class="button" href="{{ route('register') }}">Create a parent account</a>
            </div>
            <div>
                <p class="section-eyebrow">OUR LEARNING NOTES</p>
                <h2>Ideas for curious families</h2>
                @foreach ($posts as $post)
                    <article style="padding:15px 0;border-bottom:1px solid var(--line)"><span
                            class="badge">{{ $post->category }}</span>
                        <h3 style="margin:.5rem 0">{{ $post->title }}</h3>
                        <p class="muted">{{ $post->excerpt }}</p><a style="color:var(--violet);font-weight:700"
                            href="{{ route('blog.show', $post) }}">Read story →</a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    <section class="page">
        <div class="cta">
            <div>
                <p class="section-eyebrow" style="color:#ffd875">THE FUTURE STARTS WITH ONE IDEA</p>
                <h2>Ready to help your child make something amazing?</h2>
            </div><a class="button button-light" href="{{ route('register') }}">Join FutureGenius</a>
        </div>
    </section>
@endsection
