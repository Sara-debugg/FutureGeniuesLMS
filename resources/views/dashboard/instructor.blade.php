@extends('layouts.app')
@section('content')
    <section class="page">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:18px">
            <div>
                <p class="section-eyebrow">INSTRUCTOR STUDIO</p>
                <h1>Build learning that sticks</h1>
                <p class="muted">Create courses, add lessons and guide your learners.</p>
            </div><a class="button" href="{{ route('studio.courses') }}">Manage courses</a>
        </div>
        <div class="metric-grid" style="margin:28px 0">
            <div class="metric"><b>{{ $courses->count() }}</b><span class="muted">My courses</span></div>
            <div class="metric"><b>{{ $courses->sum('students_count') }}</b><span class="muted">Enrolled learners</span>
            </div>
            <div class="metric"><b>{{ $courses->where('is_published', true)->count() }}</b><span
                    class="muted">Published</span></div>
            <div class="metric"><b>{{ $courses->sum(fn($course) => $course->lessons->count()) }}</b><span
                    class="muted">Lessons created</span></div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Status</th>
                        <th>Lessons</th>
                        <th>Learners</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($courses as $course)
                        <tr>
                            <td><b>{{ $course->title }}</b><br><small class="muted">{{ $course->level }}</small></td>
                            <td><span
                                    class="status {{ $course->is_published ? '' : 'draft' }}">{{ $course->is_published ? 'Published' : 'Draft' }}</span>
                            </td>
                            <td>{{ $course->lessons->count() }}</td>
                            <td>{{ $course->students_count }}</td>
                            <td><a class="button button-small" href="{{ route('studio.courses.edit', $course) }}">Edit</a>
                            </td>
                    </tr>@empty <tr>
                            <td colspan="5">You have not created a course yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
