<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // Count only failed attempts, per email + IP, so a shared office IP is not locked out.
        $key = Str::lower($request->email) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."])->onlyInput('email');
        }

        if (!Auth::attempt($credentials)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email' => 'Login gagal'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return match (Auth::user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'user' => redirect()->route('user.dashboard'),
            'helpdesk_agent' => redirect()->route('agent.dashboard'),
            'it_support' => redirect()->route('technician.dashboard'),
            default => $this->logout($request)->withErrors(['email' => 'Role tidak dikenali']),
        };
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
