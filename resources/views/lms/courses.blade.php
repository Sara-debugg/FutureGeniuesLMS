@extends('layouts.app')
@section('content')
    <section class="page">
        <div class="section-heading">
            <p class="section-eyebrow">COURSE LIBRARY</p>
            <h1>Find their next big idea</h1>
            <p>Explore hands-on coding, robotics, AI and design experiences for young creators.</p>
        </div>
        <form class="filter-bar" method="get"><input class="form-control" name="search" value="{{ request('search') }}"
                placeholder="Search courses"><select name="level">
                <option value="">All levels</option>
                @foreach (['Beginner', 'Intermediate', 'Advanced'] as $level)
                    <option @selected(request('level') === $level)>{{ $level }}</option>
                @endforeach
            </select>
            <select name="category">
                <option value="">All topics</option>
                @foreach (['Coding', 'Robotics', 'AI', 'Web Design'] as $category)
                    <option @selected(request('category') === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <button class="button">Search</button>
        </form>
        <div class="card-grid">
            @forelse($courses as $index=>$course)
                <article class="course-card">
                    <div class="course-art {{ ['', 'robot', 'ai', 'web'][$index % 4] }}">
                        <small>{{ $course->category }}</small><span>{{ ['⌘', '🤖', '✦', '⌁'][$index % 4] }}</span>
                    </div>
                    <div class="course-body"><span class="badge">{{ $course->level }}</span>
                        <h3>{{ $course->title }}</h3>
                        <p class="muted">{{ Str::limit($course->description, 105) }}</p>
                        <div class="course-meta"><span>◷ {{ $course->duration_weeks }}
                                weeks</span><span>{{ $course->age_group }}</span></div>
                        <div class="course-footer"><span
                                class="price {{ $course->price == 0 ? 'free' : '' }}">{{ $course->price == 0 ? 'Free' : 'PKR ' . number_format($course->price) }}</span><a
                                class="button button-small" href="{{ route('courses.show', $course) }}">Details</a></div>
                    </div>
            </article>@empty <div class="empty">No courses match these filters. Try a different search.</div>
            @endforelse
        </div>
        <div class="pagination">{{ $courses->links() }}</div>
    </section>
@endsection
