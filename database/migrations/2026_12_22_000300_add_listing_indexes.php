<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Beranda dan barang terkait.
        Schema::table('products', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
            $table->index(['status', 'category_id', 'created_at']);
        });

        // Popup dan halaman notifikasi, serta angka di lonceng.
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'role', 'created_at']);
            $table->index(['user_id', 'is_read']);
        });

        // Pencarian pengingat COD yang sudah waktunya.
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['transaction_status', 'scheduled_at']);
        });

        Schema::table('wishlist_requests', function (Blueprint $table) {
            $table->index(['status', 'expired_at']);
        });
    }

    public function down(): void
    {
        // MySQL memakai indeks user_id di bawah untuk foreign key, jadi indeks penggantinya dibuat dulu.
        Schema::table('notifications', function (Blueprint $table) {
            $table->index('user_id');
        });
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'role', 'created_at']);
            $table->dropIndex(['user_id', 'is_read']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['status', 'category_id', 'created_at']);
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['transaction_status', 'scheduled_at']);
        });
        Schema::table('wishlist_requests', function (Blueprint $table) {
            $table->dropIndex(['status', 'expired_at']);
        });
    }
};
