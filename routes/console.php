<?php

use App\Services\CodReminderService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('seklov:pengingat-cod', function (CodReminderService $reminders) {
    $this->info($reminders->sendDue().' transaksi diingatkan.');
})->purpose('Kirim pengingat COD H-1 ke pembeli dan penjual');

// Jalan kalau server memasang cron: * * * * * php artisan schedule:run
Schedule::command('seklov:pengingat-cod')->hourly()->withoutOverlapping();
