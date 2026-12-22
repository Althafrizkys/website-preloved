<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\GoogleCompleteRequest;
use App\Models\User;
use App\Support\CampusEmail;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Login dengan Google (OAuth 2.0 / OpenID Connect) tanpa paket tambahan.
 * Hanya email kampus UNSIKA/UBP yang diterima. Akun baru wajib melengkapi data diri dulu.
 */
class GoogleAuthController extends Controller
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    private const SESSION_STATE = 'google_oauth_state';

    public const SESSION_SIGNUP = 'google_signup';

    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (! self::enabled()) {
            return $this->fail('Login dengan Google belum diaktifkan.');
        }

        $state = Str::random(40);
        $request->session()->put(self::SESSION_STATE, $state);

        return redirect()->away(self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expected = $request->session()->pull(self::SESSION_STATE);

        if (! self::enabled() || $request->filled('error')) {
            return $this->fail('Login dengan Google dibatalkan.');
        }

        if (! is_string($expected) || ! hash_equals($expected, (string) $request->query('state')) || ! $request->filled('code')) {
            return $this->fail('Sesi login Google tidak valid. Coba lagi.');
        }

        $profile = $this->fetchProfile((string) $request->query('code'));

        if ($profile === null) {
            return $this->fail('Gagal terhubung ke Google. Coba lagi sebentar lagi.');
        }

        $email = strtolower((string) ($profile['email'] ?? ''));

        if (($profile['email_verified'] ?? false) !== true) {
            return $this->fail('Google belum memverifikasi alamat email ini. Pastikan email kampus sudah terverifikasi di akun Google.');
        }

        if (CampusEmail::parse($email) === null) {
            return $this->fail('Login Google hanya untuk email kampus UNSIKA (@student.unsika.ac.id) atau UBP (@mhs.ubpkarawang.ac.id).');
        }

        $googleId = (string) $profile['sub'];
        $user = User::where('google_id', $googleId)->first() ?? User::where('email', $email)->first();

        if ($user !== null) {
            return $this->loginExisting($request, $user, $googleId);
        }

        // Akun baru: simpan data Google sementara, lalu minta data diri.
        $request->session()->put(self::SESSION_SIGNUP, [
            'google_id' => $googleId,
            'email' => $email,
            'name' => trim((string) ($profile['name'] ?? '')),
        ]);

        return redirect()->route('google.complete');
    }

    public function create(Request $request): View|RedirectResponse
    {
        $signup = $request->session()->get(self::SESSION_SIGNUP);

        if (! is_array($signup)) {
            return redirect()->route('login');
        }

        return view('auth.google-complete', [
            'signup' => $signup,
            'campus' => CampusEmail::parse($signup['email']),
        ]);
    }

    public function store(GoogleCompleteRequest $request): RedirectResponse
    {
        $signup = $request->signup();
        $info = CampusEmail::parse($signup['email']);

        if (User::where('email', $signup['email'])->orWhere('google_id', $signup['google_id'])->exists()) {
            $request->session()->forget(self::SESSION_SIGNUP);

            return $this->fail('Email ini sudah terdaftar. Silakan masuk lagi dengan Google.');
        }

        $user = User::create([
            'name' => $request->input('name'),
            'email' => $signup['email'],
            'npm' => $request->input('npm'),
            'campus' => $info['campus'],
            'cohort' => $info['cohort'],
            'gender' => $request->input('gender'),
            // Password acak; kalau ingin masuk pakai password, gunakan "Lupa Password".
            'password' => Str::random(40),
        ]);
        $user->forceFill([
            'google_id' => $signup['google_id'],
            'is_verified' => true,
            'email_verified_at' => now(),
        ])->save();

        $request->session()->forget(self::SESSION_SIGNUP);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    private function loginExisting(Request $request, User $user, string $googleId): RedirectResponse
    {
        if ($user->isAdmin()) {
            return $this->fail('Akun admin masuk lewat halaman login admin.');
        }

        if (! $user->is_active) {
            return $this->fail('Akun kamu telah dinonaktifkan oleh admin.');
        }

        if ($user->google_id !== null && $user->google_id !== $googleId) {
            return $this->fail('Email ini terhubung dengan akun Google lain.');
        }

        // Email sudah diverifikasi Google, jadi akun yang belum OTP ikut terverifikasi.
        $user->forceFill(array_filter([
            'google_id' => $user->google_id ?? $googleId,
            'is_verified' => $user->is_verified ? null : true,
            'email_verified_at' => $user->email_verified_at ? null : now(),
            // Password dari pendaftaran yang belum OTP bisa saja dibuat orang lain yang memakai email ini.
            // Pemilik email dapat membuat password sendiri lewat "Lupa Password".
            'password' => $user->is_verified ? null : Str::random(40),
        ], fn ($value) => $value !== null))->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchProfile(string $code): ?array
    {
        try {
            $token = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);

            if (! $token->successful() || ! $token->json('access_token')) {
                return null;
            }

            $profile = Http::withToken($token->json('access_token'))->timeout(10)->get(self::USERINFO_URL);
        } catch (ConnectionException) {
            return null;
        }

        return $profile->successful() && $profile->json('sub') ? $profile->json() : null;
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('google.callback');
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
