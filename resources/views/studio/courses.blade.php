@extends('layouts.app')
@section('content')
    <section class="page">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:15px">
            <div>
                <p class="section-eyebrow">{{ auth()->user()->isAdmin() ? 'ADMIN' : 'INSTRUCTOR' }} STUDIO</p>
                <h1>Course builder</h1>
                <p class="muted">Create a course, then add lessons and a quiz.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <div><a class="button button-outline" href="{{ route('admin.posts') }}">Blog</a> <a
                        class="button button-outline" href="{{ route('admin.users') }}">Users</a></div>
            @endif
        </div>
        <div class="two-col" style="align-items:start;margin-top:30px">
            <form class="card" method="post" action="{{ route('studio.courses.store') }}">@csrf<h2>Create a course</h2>
                <label class="form-label">Course title</label><input class="form-control" name="title"
                    value="{{ old('title') }}" required><label class="form-label">Description</label>
                <textarea name="description" required>{{ old('description') }}</textarea>
                <div class="form-grid">
                    <div><label class="form-label">Category</label><select name="category">
                            <option>Coding</option>
                            <option>Robotics</option>
                            <option>AI</option>
                            <option>Web Design</option>
                        </select></div>
                    <div><label class="form-label">Level</label><select name="level">
                            <option>Beginner</option>
                            <option>Intermediate</option>
                            <option>Advanced</option>
                        </select></div>
                    <div><label class="form-label">Age group</label><input class="form-control" name="age_group"
                            value="8-14 years" required></div>
                    <div><label class="form-label">Duration (weeks)</label><input class="form-control" type="number"
                            name="duration_weeks" value="6" min="1" required></div>
                    <div><label class="form-label">Price (PKR)</label><input class="form-control" type="number"
                            name="price" value="0" min="0" required></div>
                    <div><label class="form-label">Thumbnail URL <small class="muted">(optional)</small></label><input
                            class="form-control" type="url" name="thumbnail"></div>
                </div><label class="form-label">Learning outcomes</label>
                <textarea name="learning_outcomes" placeholder="What will learners build or understand?"></textarea>
                @if (auth()->user()->isAdmin())
                    <label class="form-label">Assign instructor <small class="muted">(leave blank to assign
                            yourself)</small></label><select name="instructor_id">
                        <option value="">Me</option>
                        @foreach ($instructors as $instructor)
                            <option value="{{ $instructor->id }}" @selected(old('instructor_id') == $instructor->id)>{{ $instructor->name }}
                            </option>
                        @endforeach
                    </select>
                @endif
                <label style="display:flex;gap:8px;align-items:center;margin:12px 0">
                    <input type="checkbox" name="is_published" value="1"> Publish now</label><button
                    class="button">Create course</button>
            </form>
            <div>
                <h2>Your courses</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($courses as $course)
                                <tr>
                                    <td><b>{{ $course->title }}</b><br><small class="muted">{{ $course->category }} ·
                                            {{ $course->level }}</small></td>
                                    <td><span
                                            class="status {{ $course->is_published ? '' : 'draft' }}">{{ $course->is_published ? 'Live' : 'Draft' }}</span>
                                    </td>
                                    <td><a class="button button-small"
                                            href="{{ route('studio.courses.edit', $course) }}">Build</a></td>
                            </tr>@empty <tr>
                                    <td colspan="3">Your courses will appear here.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
