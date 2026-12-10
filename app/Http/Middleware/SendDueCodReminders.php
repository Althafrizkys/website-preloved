<?php

namespace App\Http\Middleware;

use App\Services\CodReminderService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Cadangan kalau cron belum terpasang: setelah halaman terkirim, cek pengingat COD
 * paling sering sekali tiap beberapa menit.
 */
class SendDueCodReminders
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('seklov.cod_reminder.web_fallback')) {
            return;
        }

        $minutes = (int) config('seklov.cod_reminder.web_fallback_minutes', 10);

        if (! Cache::add('seklov:cod-reminder-check', true, now()->addMinutes($minutes))) {
            return;
        }

        try {
            app(CodReminderService::class)->sendDue();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
