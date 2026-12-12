@extends('layouts.app')
@section('content')
    <div class="auth-wrap">
        <form class="auth-card" method="post"
            action="{{ $mode === 'reset' ? route('password.update') : route('password.email') }}">@csrf<h2>
                {{ $mode === 'reset' ? 'Choose a new password' : 'Reset your password' }}</h2><label
                class="form-label">Email</label><input class="form-control" name="email" type="email"
                value="{{ old('email', $email ?? '') }}" required>
            @if ($mode === 'reset')
                <input type="hidden" name="token" value="{{ $token }}"><label class="form-label">New password (12+
                    characters)</label><input class="form-control" name="password" type="password" required
                    minlength="12"><label class="form-label">Confirm password</label><input class="form-control"
                    name="password_confirmation" type="password" required>
            @endif
            <button class="button">{{ $mode === 'reset' ? 'Save password' : 'Send reset link' }}</button>
        </form>
    </div>
@endsection
