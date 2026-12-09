<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Akun yang dinonaktifkan admin langsung dikeluarkan, termasuk sesi yang sudah login sebelumnya.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->is_active !== false) {
            return $next($request);
        }

        $loginRoute = $user->isAdmin() ? 'admin.login' : 'login';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'Akun kamu telah dinonaktifkan oleh admin.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route($loginRoute)->withErrors(['email' => $message]);
    }
}
