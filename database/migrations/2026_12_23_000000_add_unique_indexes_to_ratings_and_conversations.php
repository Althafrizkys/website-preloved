<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const KEYS = [
        'ratings' => ['transaction_id', 'reviewer_id'],
        'conversations' => ['product_id', 'buyer_id', 'seller_id'],
    ];

    public function up(): void
    {
        // Diperiksa sebelum mengubah apa pun, supaya migrasi tidak berhenti di tengah jalan.
        foreach (self::KEYS as $table => $columns) {
            $duplicates = DB::table($table)
                ->select($columns)
                ->whereNotNull($columns[0])
                ->groupBy($columns)
                ->havingRaw('count(*) > 1')
                ->get();

            if ($duplicates->isNotEmpty()) {
                throw new RuntimeException("Tabel {$table} masih punya data ganda. Jalankan `php artisan seklov:cek-data` untuk melihatnya.");
            }
        }

        // Percakapan wishlist dan chat dari profil punya product_id kosong, jadi tidak terkena aturan ini.
        foreach (self::KEYS as $table => $columns) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique($columns));
        }
    }

    public function down(): void
    {
        foreach (self::KEYS as $table => $columns) {
            // MySQL memakai indeks unik ini untuk foreign key kolom pertamanya, jadi penggantinya dibuat dulu.
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns[0]));
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropUnique($columns));
        }
    }
};
