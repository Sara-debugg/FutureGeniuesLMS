<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function loginForm()
    {
        return view('lms.auth', ['mode' => 'login']);
    }

    public function registerForm()
    {
        return view('lms.auth', ['mode' => 'register']);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['identity' => 'required|string', 'password' => 'required']);
        $field = filter_var($data['identity'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        if (! Auth::attempt([$field => $data['identity'], 'is_active' => true, 'password' => $data['password']], $request->boolean('remember'))) {
            return back()->withErrors(['identity' => 'Incorrect login details or inactive account.'])->onlyInput('identity');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required_without:phone|nullable|email|unique:users', 'phone' => 'required_without:email|nullable|regex:/^\+?[0-9]{10,15}$/|unique:users,phone', 'role' => 'required|in:student,parent,instructor', 'password' => 'required|confirmed|min:12']);
        $data['is_active'] = $data['role'] !== 'instructor';
        $user = User::create($data);
        if (! $user->is_active) {
            return redirect()->route('login')->with('success', 'Instructor application received. An administrator must activate your account.');
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Welcome to FutureGenius! Your account is ready.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
