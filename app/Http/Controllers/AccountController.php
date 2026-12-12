<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function profile(Request $request): View
    {
        return view('workspace.account', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'phone' => ['nullable', 'string', 'max:30', Rule::unique('users')->ignore($request->user()->id)], 'bio' => 'nullable|string|max:2000', 'current_password' => 'required_with:password|current_password', 'password' => 'nullable|confirmed|min:12']);
        unset($data['current_password']);
        if (! $request->user()->email && empty($data['phone'])) {
            return back()->withErrors(['phone' => 'Keep a phone number so you can still sign in.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $request->user()->update($data);
        if (isset($data['password'])) {
            $this->revokeCredentials($request->user(), $request->session()->getId());
            $request->session()->regenerate();
        }

        return back()->with('success', 'Account updated.');
    }

    public function forgot(): View
    {
        return view('workspace.password', ['mode' => 'forgot']);
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('workspace.password', ['mode' => 'reset', 'token' => $token, 'email' => $request->query('email')]);
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        return back()->with('success', 'If this email is registered, a reset link will be sent.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => 'required|confirmed|min:12']);
        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $this->revokeCredentials($user);
            event(new PasswordReset($user));
        });

        return $status === Password::PasswordReset ? redirect()->route('login')->with('success', 'Password reset. You can now log in.') : back()->withErrors(['email' => __($status)]);
    }

    public function google(Request $request): RedirectResponse
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret'), 503, 'Google sign-in is not configured yet. Please use email or phone.');
        $state = Str::random(48);
        $request->session()->put('oauth_state', $state);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id' => config('services.google.client_id'), 'redirect_uri' => route('oauth.google.callback'), 'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $state]));
    }

    private function revokeCredentials(User $user, ?string $currentSession = null): void
    {
        DB::table('api_tokens')->where('user_id', $user->id)->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->when($currentSession, fn ($query) => $query->where('id', '!=', $currentSession))->delete();
        }
        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        $state = $request->session()->pull('oauth_state');
        abort_unless(is_string($state) && hash_equals($state, (string) $request->query('state')) && $request->filled('code'), 403, 'Invalid sign-in response.');
        $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', ['client_id' => config('services.google.client_id'), 'client_secret' => config('services.google.client_secret'), 'redirect_uri' => route('oauth.google.callback'), 'grant_type' => 'authorization_code', 'code' => $request->query('code')])->throw()->json('access_token');
        $identity = Http::withToken($token)->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
        abort_unless(($identity['email_verified'] ?? false) === true && filter_var($identity['email'] ?? '', FILTER_VALIDATE_EMAIL), 403);
        $user = User::firstOrCreate(['email' => $identity['email']], ['name' => $identity['name'] ?? 'Learner', 'password' => Str::random(64), 'role' => 'student']);
        abort_unless($user->is_active, 403);
        $user->forceFill(['email_verified_at' => now()])->save();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
