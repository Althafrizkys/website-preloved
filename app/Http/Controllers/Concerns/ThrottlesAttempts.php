<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Membatasi percobaan yang salah (password, kode OTP) agar tidak bisa ditebak terus-menerus.
 */
trait ThrottlesAttempts
{
    /**
     * Tolak permintaan bila kunci ini sudah melewati batas percobaan salah.
     */
    protected function ensureNotThrottled(string $key, int $maxAttempts, string $field): void
    {
        if (! RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return;
        }

        $seconds = RateLimiter::availableIn($key);
        $wait = $seconds >= 60
            ? ceil($seconds / 60).' menit'
            : $seconds.' detik';

        throw ValidationException::withMessages([
            $field => "Terlalu banyak percobaan. Coba lagi dalam {$wait}.",
        ]);
    }

    protected function recordFailedAttempt(string $key, int $decaySeconds): void
    {
        RateLimiter::hit($key, $decaySeconds);
    }

    protected function clearAttempts(string $key): void
    {
        RateLimiter::clear($key);
    }
}
