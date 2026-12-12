@extends('layouts.app')
@section('content')
    <div class="auth-wrap">
        <div class="auth-card">
            <div class="auth-title"><span class="brand-mark" style="margin:auto">FG</span>
                <h2 style="margin-top:14px">{{ $mode === 'login' ? 'Welcome back' : 'Start creating' }}</h2>
                <p>{{ $mode === 'login' ? 'Log in to continue your FutureGenius journey.' : 'A world of ideas is waiting for you.' }}
                </p>
            </div>
            <form method="post" action="{{ $mode === 'login' ? route('login') : route('register') }}">@csrf @if ($mode === 'register')
                    <div class="form-grid">
                        <div><label class="form-label">Full name</label><input class="form-control" name="name"
                                value="{{ old('name') }}" required></div>
                        <div><label class="form-label">I am joining as</label><select name="role">
                                <option value="student">Student</option>
                                <option value="parent">Parent</option>
                                <option value="instructor">Instructor</option>
                            </select></div>
                    </div><label class="form-label">Email address</label><input class="form-control" type="email"
                        name="email" value="{{ old('email') }}"><label class="form-label">Phone number <small
                            class="muted">(email or phone required)</small></label><input class="form-control"
                        name="phone" value="{{ old('phone') }}" placeholder="03XXXXXXXXX">
                @else
                    <label class="form-label">Email or phone number</label><input class="form-control" name="identity"
                        value="{{ old('identity') }}" required autofocus>
                @endif
                <label class="form-label">
                    Password</label><input class="form-control" type="password" name="password" required>
                @if ($mode === 'register')
                    <label class="form-label">Confirm password</label><input class="form-control" type="password"
                        name="password_confirmation" required>
                @else
                    <label style="display:flex;gap:8px;align-items:center;font-size:.86rem;margin:10px 0 18px"><input
                            type="checkbox" name="remember"> Keep me logged in</label>
                @endif
                <button class="button">{{ $mode === 'login' ? 'Log in' : 'Create my account' }}</button>
            </form>
            @if ($mode === 'login')
                <p class="auth-switch"><a href="{{ route('password.request') }}">Forgot password?</a></p>
            @endif
            @if (config('services.google.client_id'))
                <p class="auth-switch"><a class="button button-outline" href="{{ route('oauth.google') }}">Continue with
                        Google</a></p>
            @endif
            <p class="auth-switch">{{ $mode === 'login' ? 'New to FutureGenius?' : 'Already have an account?' }} <a
                    href="{{ $mode === 'login' ? route('register') : route('login') }}">{{ $mode === 'login' ? 'Join free' : 'Log in' }}</a>
            </p>
        </div>
    </div>
@endsection
