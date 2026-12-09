<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\ThrottlesAttempts;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminLoginController extends Controller
{
    use ThrottlesAttempts;

    // Login admin lebih ketat: 5 password salah per email + IP, lalu dikunci 5 menit.
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function create(): View
    {
        return view('auth.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $request->validate(
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ],
            [
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        $throttleKey = 'admin-login:'.Str::lower((string) $request->input('email')).'|'.$request->ip();
        $this->ensureNotThrottled($throttleKey, self::MAX_ATTEMPTS, 'email');

        $user = User::where('email', $request->input('email'))->first();

        // Pesan sama untuk email tidak terdaftar, akun bukan admin, maupun password salah.
        if ($user === null || ! $user->isAdmin() || ! Hash::check($request->input('password'), $user->password)) {
            $this->recordFailedAttempt($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password salah.']);
        }

        $this->clearAttempts($throttleKey);

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun admin ini telah dinonaktifkan.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }
}