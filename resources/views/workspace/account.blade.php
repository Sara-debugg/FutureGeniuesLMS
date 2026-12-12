@extends('layouts.app')
@section('content')
    <section class="page" style="max-width:750px">
        <h1>Your account</h1>
        <form class="card" method="post" action="{{ route('account.update') }}">@csrf @method('put')<label
                class="form-label">Name</label><input class="form-control" name="name" value="{{ old('name', $user->name) }}"
                required><label class="form-label">Email</label>
            <p>{{ $user->email }}</p><label class="form-label">Phone</label><input class="form-control" name="phone"
                value="{{ old('phone', $user->phone) }}"><label class="form-label">About you</label>
            <textarea name="bio">{{ old('bio', $user->bio) }}</textarea>
            <h3>Change password</h3><label class="form-label">Current password</label><input class="form-control"
                type="password" name="current_password" autocomplete="current-password"><label class="form-label">New
                password (12+ characters)</label><input class="form-control" type="password" name="password"
                autocomplete="new-password"><label class="form-label">Confirm new password</label><input
                class="form-control" type="password" name="password_confirmation"><button class="button">Save
                changes</button>
        </form>
    </section>
@endsection
