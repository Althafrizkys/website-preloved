<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\Factory as Queue;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Email yang dikirim di luar permintaan halaman. Jalurnya diatur config seklov.mail_queue,
 * sengaja terpisah dari QUEUE_CONNECTION supaya kode OTP tidak tertahan di antrean tanpa worker.
 *
 * Isi antrean dienkripsi karena memuat kode OTP.
 */
abstract class QueuedMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    /** @var array<int, int> Jeda singkat karena kode OTP hanya berlaku lima menit. */
    public array $backoff = [10, 30];

    public function queue(Queue $queue)
    {
        $this->connection ??= config('seklov.mail_queue');

        return parent::queue($queue);
    }
}
