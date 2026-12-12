@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">ADMIN ACCESS</p>
        <h1>Community accounts</h1>
        <p class="muted">Manage roles, account availability and parent-child visibility.</p>
        <div class="two-col" style="align-items:start;margin-top:28px">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Person</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Points</th>
                            <th>Save</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td><b>{{ $user->name }}</b><br><small>{{ $user->email }}</small></td>
                                <td>
                                    <form method="post" action="{{ route('admin.users.update', $user) }}">@csrf
                                        @method('PATCH')<select name="role">
                                            @foreach (['admin', 'instructor', 'student', 'parent'] as $role)
                                                <option @selected($user->role === $role)>{{ $role }}</option>
                                            @endforeach
                                        </select>
                                </td>
                                <td><select name="is_active">
                                        <option value="1" @selected($user->is_active)>Active</option>
                                        <option value="0" @selected(!$user->is_active)>Inactive</option>
                                    </select></td>
                                <td>{{ $user->points }}</td>
                                <td><button class="button button-small">Save</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <form class="card" method="post" action="{{ route('admin.parent-links.store') }}">@csrf<h2>Link a parent to a
                    child</h2>
                <p class="muted">This allows a parent to view their child's progress in the Parent Portal.</p><label
                    class="form-label">Parent account</label><select name="parent_id" required>
                    @forelse($parents as $parent)
                    <option value="{{ $parent->id }}">{{ $parent->name }} — {{ $parent->email }}</option>@empty
                        <option>No parent accounts</option>
                    @endforelse
                </select>
                <label class="form-label">Student account</label><select name="student_id" required>
                    @forelse($students as $student)
                    <option value="{{ $student->id }}">{{ $student->name }} — {{ $student->email }}</option>@empty
                        <option>No student accounts</option>
                    @endforelse
                </select><button class="button">Link accounts</button>
            </form>
        </div>
    </section>
@endsection
