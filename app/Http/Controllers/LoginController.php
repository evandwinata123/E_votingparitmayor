<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Display the login page.
     */
    public function show(): mixed
    {
        if (Auth::check()) {
            return redirect(Controller::dashboardPathFor(Auth::user()));
        }

        return view('auth.login');
    }

    /**
     * Attempt to authenticate the user.
     */
    public function store(Request $request): mixed
    {
        // Throws \Illuminate\Validation\ValidationException when invalid; the
        // framework redirects back with errors + old input automatically.
        $credentials = $request->validate([
            'nik' => ['required', 'digits:16'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt([
            'nik' => $credentials['nik'],
            'password' => $credentials['password'],
        ])) {
            return back()
                ->withErrors(['nik' => 'NIK atau password yang Anda masukkan tidak valid.'])
                ->withInput($request->only(['nik']));
        }

        $request->session()->regenerate();

        ActivityLog::record(
            'login',
            Auth::user()->name.' melakukan login ke sistem',
            $request->ip(),
        );

        return redirect()->intended(Controller::dashboardPathFor(Auth::user()));
    }

    /**
     * Log the current user out.
     */
    public function logout(Request $request): mixed
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
