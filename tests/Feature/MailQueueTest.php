<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

class MailQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_otp_dikirim_setelah_halaman_selesai_tanpa_worker(): void
    {
        // Apa pun isi QUEUE_CONNECTION di server, OTP tidak boleh menunggu worker yang belum ada.
        config(['queue.default' => 'database']);

        Mail::to('mahasiswa@student.unsika.ac.id')->send(new OtpMail('123456'));
        $this->assertCount(0, $this->sentMessages());

        app(DeferredCallbackCollection::class)->invoke();
        $this->assertCount(1, $this->sentMessages());
        $this->assertStringContainsString('123456', $this->sentMessages()->first()->toString());
    }

    public function test_server_email_mati_tidak_membuat_pendaftaran_error(): void
    {
        Exceptions::fake();
        Mail::extend('mati', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new RuntimeException('SMTP mati');
            }

            public function __toString(): string
            {
                return 'mati';
            }
        });
        config(['mail.default' => 'mati', 'mail.mailers.mati' => ['transport' => 'mati']]);

        $this->post('/register', [
            'name' => 'Mahasiswa',
            'email' => '2410631170172@student.unsika.ac.id',
            'npm' => '2410631170172',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/otp');

        $this->assertSame(1, User::count());
        Exceptions::assertReported(fn (RuntimeException $exception) => $exception->getMessage() === 'SMTP mati');
    }

    public function test_email_bisa_diantrekan_ke_database_dan_kodenya_terenkripsi(): void
    {
        config(['seklov.mail_queue' => 'database']);

        Mail::to('mahasiswa@student.unsika.ac.id')->send(new OtpMail('123456'));

        $payload = DB::table('jobs')->value('payload');
        $this->assertNotNull($payload);
        $this->assertStringNotContainsString('123456', $payload);
        $this->assertSame(3, json_decode($payload, true)['maxTries']);

        Artisan::call('queue:work', ['connection' => 'database', '--once' => true]);
        $this->assertCount(1, $this->sentMessages());
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function sentMessages(): \Illuminate\Support\Collection
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages();
    }
}
