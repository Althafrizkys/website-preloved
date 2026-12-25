<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kosong berarti wishlist berlaku selamanya.
        Schema::table('wishlist_requests', function (Blueprint $table) {
            $table->dateTime('expired_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('wishlist_requests')->whereNull('expired_at')->update(['expired_at' => now()->addDays(30)]);

        Schema::table('wishlist_requests', function (Blueprint $table) {
            $table->dateTime('expired_at')->nullable(false)->change();
        });
    }
};
