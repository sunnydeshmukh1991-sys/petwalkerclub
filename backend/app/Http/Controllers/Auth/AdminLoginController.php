<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AdminLoginController extends Controller
{
    public function show()
    {
        return view('auth.admin-login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        $key = 'admin-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).'s.']);
        }
        if (! Auth::attempt($data + ['role' => 'admin', 'status' => 'active'], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);
            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->user()->update(['last_login_at' => now()]);
        return redirect()->intended(route('admin.dashboard'));
    }
}
