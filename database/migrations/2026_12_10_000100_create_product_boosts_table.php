<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_boosts', function (Blueprint $table) {
            $table->id('boost_id');
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->unsignedTinyInteger('days');
            $table->unsignedInteger('price');
            // Belum ada pembayaran asli; nilai lain disiapkan untuk payment gateway nanti.
            $table->string('payment_method', 30)->default('simulasi');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_boosts');
    }
};
