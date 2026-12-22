<?php

use App\Models\ProductMedia;
use App\Models\User;
use App\Models\WishlistRequest;
use App\Services\CodReminderService;
use App\Services\PhotoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('seklov:pengingat-cod', function (CodReminderService $reminders) {
    $this->info($reminders->sendDue().' transaksi diingatkan.');
})->purpose('Kirim pengingat COD H-1 ke pembeli dan penjual');

Artisan::command('seklov:rapikan-foto', function (PhotoService $photos) {
    $cleaned = 0;
    $thumbnails = 0;
    $failed = 0;

    // Satu file yang hilang atau rusak tidak menghentikan foto lainnya.
    $process = function (string $path, ?ProductMedia $media = null) use ($photos, &$cleaned, &$thumbnails, &$failed): void {
        try {
            if (! Storage::disk('public')->exists($path)) {
                throw new RuntimeException('File tidak ditemukan.');
            }

            $cleaned += (int) $photos->cleanStored($path);

            if ($media !== null && $media->thumbnail_url === null) {
                $media->update([
                    'thumbnail_url' => $photos->createThumbnail($path),
                    'file_size' => Storage::disk('public')->size($path),
                ]);
                $thumbnails += (int) ($media->thumbnail_url !== null);
            }
        } catch (Throwable $exception) {
            $failed++;
            $this->warn($path.': '.$exception->getMessage());
        }
    };

    foreach (ProductMedia::query()->where('media_type', 'foto')->lazyById(100, 'media_id') as $media) {
        $process($media->media_url, $media);
    }

    foreach (User::query()->whereNotNull('profile_photo')->lazyById(100, 'user_id') as $user) {
        $process($user->profile_photo);
    }

    foreach (WishlistRequest::query()->whereNotNull('image')->lazyById(100, 'request_id') as $wishlist) {
        $process($wishlist->image);
    }

    $this->info("{$cleaned} foto dibersihkan, {$thumbnails} thumbnail dibuat, {$failed} gagal.");
})->purpose('Hapus metadata lokasi dari foto lama dan buat thumbnail yang belum ada');

// Jalan kalau server memasang cron: * * * * * php artisan schedule:run
Schedule::command('seklov:pengingat-cod')->hourly()->withoutOverlapping();
