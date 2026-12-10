<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ID akun Google untuk login dengan Google.
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique()->after('email');
        });

        // Penanda pengingat COD H-1 sudah dikirim, supaya tidak terkirim dua kali.
        Schema::table('transactions', function (Blueprint $table) {
            $table->dateTime('cod_reminder_sent_at')->nullable()->after('scheduled_at');
        });

        // Notifikasi pengingat COD menunjuk ke transaksinya.
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('transaction_id')->nullable()->after('negotiation_id')
                ->constrained('transactions', 'transaction_id')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transaction_id');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('cod_reminder_sent_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn('google_id');
        });
    }
};
