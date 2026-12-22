<?php

use App\Models\ProductMedia;
use App\Models\User;
use App\Models\WishlistRequest;
use App\Services\CodReminderService;
use App\Services\PhotoService;
use App\Services\VideoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

Artisan::command('seklov:rapikan-video', function (VideoService $videos) {
    $cleaned = 0;
    $failed = 0;

    foreach (ProductMedia::query()->where('media_type', 'video')->lazyById(100, 'media_id') as $media) {
        try {
            $cleaned += (int) $videos->cleanStored($media->media_url);
        } catch (Throwable $exception) {
            $failed++;
            $this->warn($media->media_url.': '.$exception->getMessage());
        }
    }

    $this->info("{$cleaned} video dibersihkan, {$failed} gagal.");
})->purpose('Hapus metadata lokasi dari video lama');

/*
 * Akun yang didaftarkan lewat form, tidak pernah memasukkan OTP, lalu terhubung ke Google.
 * Password-nya bisa saja dibuat orang lain, kecuali pemilik email sudah menggantinya lewat "Lupa Password".
 */
$googleAccountsToSecure = fn () => User::query()
    ->whereNotNull('google_id')
    ->whereExists(fn ($query) => $query->from('email_verifications')->whereColumn('email_verifications.user_id', 'users.user_id'))
    ->whereNotExists(fn ($query) => $query->from('email_verifications')->whereColumn('email_verifications.user_id', 'users.user_id')->whereNotNull('verified_at'))
    ->whereNotExists(fn ($query) => $query->from('password_resets')->whereColumn('password_resets.user_id', 'users.user_id')->whereNotNull('used_at'));

Artisan::command('seklov:cek-data', function () use ($googleAccountsToSecure) {
    $duplicates = fn (string $table, array $columns) => DB::table($table)
        ->select($columns)
        ->selectRaw('count(*) as jumlah')
        ->whereNotNull($columns[0])
        ->groupBy($columns)
        ->havingRaw('count(*) > 1')
        ->get();

    foreach ([
        'Rating ganda' => $duplicates('ratings', ['transaction_id', 'reviewer_id']),
        'Percakapan ganda' => $duplicates('conversations', ['product_id', 'buyer_id', 'seller_id']),
        'Akun Google yang password-nya perlu diganti' => $googleAccountsToSecure()->get(['user_id', 'email_verified_at']),
    ] as $label => $rows) {
        $this->line($label.': '.$rows->count());
        $rows->each(fn ($row) => $this->line('  '.json_encode($row)));
    }
})->purpose('Periksa data ganda dan akun Google lama tanpa mengubah apa pun');

Artisan::command('seklov:amankan-akun-google', function () use ($googleAccountsToSecure) {
    $users = $googleAccountsToSecure()->get();

    // Pemiliknya tetap bisa masuk dengan Google atau membuat password baru lewat "Lupa Password".
    $users->each(fn (User $user) => $user->update(['password' => Str::random(40)]));

    $this->info($users->count().' akun diamankan.');
})->purpose('Ganti password akun Google lama yang mungkin dibuat orang lain');

// Jalan kalau server memasang cron: * * * * * php artisan schedule:run
Schedule::command('seklov:pengingat-cod')->hourly()->withoutOverlapping();
