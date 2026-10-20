<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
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
     *
     * Warga wajib login memakai NIK (16 digit).
     * Admin / Super Admin boleh memakai NIK atau Email.
     */
    public function store(Request $request): mixed
    {
        // Dukung field baru `login` sekaligus field lama `nik` (kompatibilitas test & client lama).
        $loginInput = trim((string) $request->input('login', $request->input('nik', '')));

        $request->merge(['login' => $loginInput]);

        // Throws \Illuminate\Validation\ValidationException when invalid; the
        // framework redirects back with errors + old input automatically.
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required'],
        ], [
            'login.required' => 'NIK atau Email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $login = trim($credentials['login']);
        $isEmail = str_contains($login, '@');

        if ($isEmail) {
            $email = strtolower($login);

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return back()
                    ->withErrors([
                        'login' => 'Format Email tidak valid. Login Email khusus untuk Admin / Super Admin.',
                        'nik' => 'Format Email tidak valid. Login Email khusus untuk Admin / Super Admin.',
                    ])
                    ->withInput($request->only(['login']));
            }

            $user = User::query()->where('email', $email)->first();

            // Email khusus Admin / Super Admin — warga wajib pakai NIK.
            if ($user && ! in_array($user->role, ['admin', 'superadmin'], true)) {
                return back()
                    ->withErrors([
                        'login' => 'Akun warga wajib login menggunakan NIK. Login Email khusus untuk Admin / Super Admin.',
                        'nik' => 'Akun warga wajib login menggunakan NIK. Login Email khusus untuk Admin / Super Admin.',
                    ])
                    ->withInput($request->only(['login']));
            }

            $attempted = Auth::attempt([
                'email' => $email,
                'password' => $credentials['password'],
            ]);
        } else {
            $nik = preg_replace('/\D/', '', $login);

            if (strlen($nik) !== 16) {
                return back()
                    ->withErrors([
                        'login' => 'NIK harus berjumlah tepat 16 digit angka.',
                        'nik' => 'NIK harus berjumlah tepat 16 digit angka.',
                    ])
                    ->withInput($request->only(['login']));
            }

            $attempted = Auth::attempt([
                'nik' => $nik,
                'password' => $credentials['password'],
            ]);
        }

        if (! $attempted) {
            return back()
                ->withErrors([
                    'login' => 'NIK / Email atau password yang Anda masukkan tidak valid.',
                    'nik' => 'NIK / Email atau password yang Anda masukkan tidak valid.',
                ])
                ->withInput($request->only(['login']));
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
