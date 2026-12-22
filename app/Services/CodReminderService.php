<?php

namespace App\Services;

use App\Mail\CodReminderMail;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pengingat COD H-1: saat jadwal COD tinggal 24 jam lagi atau kurang, pembeli dan penjual
 * mendapat notifikasi di lonceng dan email. Tiap transaksi hanya diingatkan sekali.
 */
class CodReminderService
{
    /**
     * Kirim semua pengingat yang sudah waktunya. Mengembalikan jumlah transaksi yang diingatkan.
     */
    public function sendDue(): int
    {
        $hours = (int) config('seklov.cod_reminder.hours_before', 24);
        $sent = 0;

        Transaction::query()
            ->where('transaction_status', 'dijadwalkan')
            ->whereNull('cod_reminder_sent_at')
            ->whereBetween('scheduled_at', [now(), now()->addHours($hours)])
            ->orderBy('scheduled_at')
            ->each(function (Transaction $transaction) use (&$sent) {
                // Klaim dulu supaya cron dan cadangan web tidak mengirim dua kali.
                $claimed = Transaction::query()
                    ->whereKey($transaction->getKey())
                    ->whereNull('cod_reminder_sent_at')
                    ->update(['cod_reminder_sent_at' => now()]);

                if ($claimed === 1) {
                    $this->remind($transaction);
                    $sent++;
                }
            });

        return $sent;
    }

    private function remind(Transaction $transaction): void
    {
        $transaction->loadMissing(['buyer', 'seller', 'meetingPoint', 'items.product']);

        $item = $transaction->items->first();
        $productName = $item?->item_name_snapshot ?? $item?->product?->product_name ?? 'Barang';
        $extra = $transaction->items->count() - 1;
        $itemLabel = $productName.($extra > 0 ? ' +'.$extra.' barang' : '');
        $place = $transaction->meetingPoint?->point_name ?? 'titik COD';
        $day = self::dayLabel($transaction);
        $time = $transaction->scheduled_at->format('H.i');

        foreach ([
            ['user' => $transaction->buyer, 'other' => $transaction->seller, 'role' => 'pembeli', 'tip' => 'Siapkan uang pas dan cek barang sebelum membayar.'],
            ['user' => $transaction->seller, 'other' => $transaction->buyer, 'role' => 'penjual', 'tip' => 'Bawa barangnya dan datang tepat waktu.'],
        ] as $party) {
            if (! $party['user'] instanceof User) {
                continue;
            }

            UserNotification::create([
                'user_id' => $party['user']->user_id,
                'product_id' => $item?->product_id,
                'transaction_id' => $transaction->transaction_id,
                'role' => $party['role'],
                'notification_type' => 'pengingat_cod',
                'title' => 'Jadwal COD '.$day.' — '.$itemLabel,
                'message' => $place.' · pukul '.$time.' dengan '.($party['other']?->name ?? 'pengguna Seklov').'. '.$party['tip'],
            ]);

            try {
                $mail = new CodReminderMail($transaction, $party['user'], $party['other'], $itemLabel, $party['tip']);

                // Pengingat sudah berjalan di belakang layar (cron atau setelah halaman terkirim), jadi tidak perlu ditunda lagi.
                if (config('seklov.mail_queue') === 'deferred') {
                    $mail->onConnection('sync');
                }

                Mail::to($party['user']->email)->send($mail);
            } catch (Throwable $exception) {
                // Email gagal tidak boleh menggagalkan notifikasi di website.
                report($exception);
            }
        }
    }

    /**
     * "besok" atau "hari ini", dihitung dari tanggal jadwal COD.
     */
    public static function dayLabel(Transaction $transaction): string
    {
        return $transaction->scheduled_at?->isToday() ? 'hari ini' : 'besok';
    }
}
