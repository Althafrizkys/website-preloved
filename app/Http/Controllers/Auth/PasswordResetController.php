<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\ThrottlesAttempts;
use App\Http\Controllers\Controller;
use App\Mail\PasswordResetMail;
use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    use ThrottlesAttempts;

    // Email yang sedang menunggu kode (tersimpan di session, tanpa membuka apakah email terdaftar).
    private const SESSION_EMAIL = 'password_reset_email';

    // Waktu permintaan kode terakhir di session ini. Dipakai untuk hitung mundur supaya sama bagi semua email.
    private const SESSION_REQUESTED_AT = 'password_reset_requested_at';

    // User yang kodenya sudah benar dan boleh mengisi password baru.
    private const SESSION_VERIFIED = 'password_reset_verified';

    // Batas waktu mengisi password baru setelah kode benar.
    private const VERIFIED_WINDOW_MINUTES = 10;

    // Batas total kode salah per email, tidak ikut ter-reset saat kode dikirim ulang.
    private const MAX_WRONG_CODES = 15;

    private const LOCK_SECONDS = 3600;

    public function __construct(private PasswordResetService $resets) {}

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower($request->text('email'))]);

        $request->validate(
            ['email' => ['required', 'email']],
            [
                'email.required' => 'Email kampus wajib diisi.',
                'email.email' => 'Format email tidak valid.',
            ]
        );

        $email = (string) $request->input('email');
        $this->sendCode($request, $email);

        $request->session()->forget(self::SESSION_VERIFIED);
        $request->session()->put(self::SESSION_EMAIL, $email);

        return redirect()->route('password.otp');
    }

    public function otp(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if ($email === null) {
            return redirect()->route('password.request');
        }

        return view('auth.otp', [
            'email' => $email,
            'wait' => $this->secondsUntilResend($request),
            'verifyRoute' => 'password.otp.verify',
            'resendRoute' => 'password.otp.resend',
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if ($email === null) {
            return redirect()->route('password.request');
        }

        $request->validate(
            ['code' => ['required', 'digits:6']],
            [
                'code.required' => 'Kode OTP wajib diisi.',
                'code.digits' => 'Kode OTP harus 6 digit angka.',
            ]
        );

        $throttleKey = 'password-reset-verify:'.$email;
        $this->ensureNotThrottled($throttleKey, self::MAX_WRONG_CODES, 'code');

        $user = $this->userForEmail($email);

        $result = $user === null
            ? PasswordResetService::INVALID
            : $this->resets->verify($user, (string) $request->input('code'));

        if ($result === PasswordResetService::OK) {
            $this->clearAttempts($throttleKey);
            $request->session()->forget(self::SESSION_EMAIL);
            $request->session()->put(self::SESSION_VERIFIED, [
                'user_id' => $user->user_id,
                'at' => now()->getTimestamp(),
            ]);

            return redirect()->route('password.reset');
        }

        $this->recordFailedAttempt($throttleKey, self::LOCK_SECONDS);

        // Satu pesan dan satu hitungan untuk semua sebab. Kalau dibedakan, orang bisa tahu email mana yang terdaftar.
        return back()->withErrors(['code' => 'Kode OTP salah atau sudah tidak berlaku. Periksa lagi atau kirim ulang kode.']);
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if ($email === null) {
            return redirect()->route('password.request');
        }

        $wait = $this->secondsUntilResend($request);

        if ($wait > 0) {
            return back()->withErrors(['code' => "Tunggu {$wait} detik sebelum kirim ulang kode."]);
        }

        $this->sendCode($request, $email);

        return back()->with('status', 'Kode baru sudah dikirim.');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        if ($this->verifiedUser($request) === null) {
            return redirect()->route('password.request');
        }

        return view('auth.new-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->verifiedUser($request);

        if ($user === null) {
            return redirect()->route('password.request');
        }

        $request->validate(
            ['password' => ['required', 'string', 'min:8', 'confirmed']],
            [
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak sama.',
            ]
        );

        $user->update(['password' => $request->input('password')]);
        $this->resets->markUsed($user);

        $request->session()->forget([self::SESSION_VERIFIED, self::SESSION_EMAIL, self::SESSION_REQUESTED_AT]);

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan login.');
    }

    /**
     * Kirim kode bila akunnya ada dan kode sebelumnya sudah lewat 60 detik.
     * Pemanggil selalu memberi jawaban yang sama, terdaftar atau tidak.
     */
    private function sendCode(Request $request, string $email): void
    {
        $user = $this->userForEmail($email);

        if ($user !== null && $this->resets->secondsUntilResend($user) === 0) {
            Mail::to($user->email)->send(new PasswordResetMail($this->resets->issue($user)));
        }

        $request->session()->put(self::SESSION_REQUESTED_AT, now()->getTimestamp());
    }

    private function secondsUntilResend(Request $request): int
    {
        $requestedAt = (int) $request->session()->get(self::SESSION_REQUESTED_AT, 0);

        return max(0, $requestedAt + PasswordResetService::RESEND_SECONDS - now()->getTimestamp());
    }

    private function userForEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * User yang kodenya sudah benar dan masih dalam batas waktu mengisi password baru.
     */
    private function verifiedUser(Request $request): ?User
    {
        $data = $request->session()->get(self::SESSION_VERIFIED);

        if (! is_array($data)) {
            return null;
        }

        $age = now()->getTimestamp() - (int) ($data['at'] ?? 0);

        if ($age > self::VERIFIED_WINDOW_MINUTES * 60) {
            return null;
        }

        return User::find($data['user_id'] ?? null);
    }
}