<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Isi transaction_id notifikasi transaksi lama, supaya tautannya tidak perlu dicari satu per satu saat halaman dibuka. */
    public function up(): void
    {
        DB::table('notifications')
            ->where('notification_type', 'transaksi')
            ->whereNull('transaction_id')
            ->whereNotNull('product_id')
            ->update([
                'transaction_id' => DB::raw('(
                    select max(transactions.transaction_id)
                    from transactions
                    inner join transaction_items on transaction_items.transaction_id = transactions.transaction_id
                    where transaction_items.product_id = notifications.product_id
                    and (transactions.buyer_id = notifications.user_id or transactions.seller_id = notifications.user_id)
                )'),
            ]);
    }

    public function down(): void
    {
        // Data yang sudah terisi tetap benar tanpa migrasi ini.
    }
};
