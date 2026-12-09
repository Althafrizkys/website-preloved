<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Status "diarsipkan": barang disembunyikan admin, tapi tetap ada untuk riwayat transaksi.
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->enum('status', ['tersedia', 'terjual', 'diarsipkan'])->default('tersedia')->change();
        });
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('products')->where('status', 'diarsipkan')->update(['status' => 'terjual']);

        Schema::table('products', function (Blueprint $table) {
            $table->enum('status', ['tersedia', 'terjual'])->default('tersedia')->change();
        });
    }
};
