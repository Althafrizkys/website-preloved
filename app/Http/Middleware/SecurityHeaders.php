<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Hanya <script> dengan nonce ini yang boleh berjalan. Di Blade: nonce="{{ Vite::cspNonce() }}".
        $nonce = Str::random(32);
        Vite::useCspNonce($nonce);

        $response = $next($request);

        // Alamat lengkap halaman (misalnya nomor transaksi) tidak ikut terkirim ke situs lain.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Browser yang pernah membuka lewat HTTPS tidak lagi memakai HTTP selama 30 hari.
        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=2592000');
        }

        if (! $this->isDevelopmentPage($response)) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));
        }

        return $response;
    }

    /** Server `npm run dev` dan halaman error Laravel memakai skrip sendiri. Keduanya tidak ada di situs live. */
    private function isDevelopmentPage(Response $response): bool
    {
        return Vite::isRunningHot()
            || (config('app.debug') && $response->getStatusCode() >= 500);
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        // Foto dan video memakai APP_URL, yang di laptop bisa berbeda dari alamat yang sedang dibuka.
        $url = parse_url(Storage::disk('public')->url(''));
        $files = isset($url['scheme'], $url['host'])
            ? ' '.$url['scheme'].'://'.$url['host'].(isset($url['port']) ? ':'.$url['port'] : '')
            : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            // Atribut style="" dipakai di beberapa halaman, jadi gaya inline tetap diizinkan.
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data: blob:{$files}",
            "media-src 'self' blob:{$files}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
