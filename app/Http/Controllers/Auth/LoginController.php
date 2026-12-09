<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\ThrottlesAttempts;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Mail\OtpMail;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    use ThrottlesAttempts;

    // Maksimal 5 password salah per email + IP, lalu dikunci 1 menit.
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, OtpService $otp): RedirectResponse
    {
        $throttleKey = 'login:'.Str::lower((string) $request->input('email')).'|'.$request->ip();
        $this->ensureNotThrottled($throttleKey, self::MAX_ATTEMPTS, 'email');

        $user = User::where('email', $request->input('email'))->first();

        // Pesan sama untuk email tidak terdaftar, akun admin (login lewat /admin/login), maupun password salah.
        if ($user === null || $user->isAdmin() || ! Hash::check($request->input('password'), $user->password)) {
            $this->recordFailedAttempt($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password salah.']);
        }

        $this->clearAttempts($throttleKey);

        // Akun dinonaktifkan oleh admin.
        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun kamu telah dinonaktifkan oleh admin.']);
        }

        // Akun belum diverifikasi: lanjutkan ke halaman OTP.
        if (! $user->is_verified) {
            if ($otp->secondsUntilResend($user) === 0) {
                Mail::to($user->email)->send(new OtpMail($otp->issue($user)));
            }

            $request->session()->put('otp_user_id', $user->user_id);

            return redirect()->route('otp.show');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }
}