<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Alamat lengkap halaman (misalnya nomor transaksi) tidak ikut terkirim ke situs lain.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Browser yang pernah membuka lewat HTTPS tidak lagi memakai HTTP selama 30 hari.
        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=2592000');
        }

        return $response;
    }
}
