<?php

namespace Tests\Feature;

use App\Mail\CodReminderMail;
use App\Models\CampusMeetingPoint;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CodReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
    }

    public function test_pengingat_dikirim_ke_pembeli_dan_penjual_sekali_saja(): void
    {
        [$transaction, $seller, $buyer] = $this->transaction('dijadwalkan', now()->addHours(20));

        $this->artisan('seklov:pengingat-cod')->expectsOutput('1 transaksi diingatkan.')->assertSuccessful();

        $this->assertNotNull($transaction->fresh()->cod_reminder_sent_at);
        $this->assertSame(2, UserNotification::where('notification_type', 'pengingat_cod')->count());

        $buyerNote = UserNotification::where('user_id', $buyer->user_id)->where('notification_type', 'pengingat_cod')->first();
        $this->assertSame('pembeli', $buyerNote->role);
        $this->assertSame($transaction->transaction_id, $buyerNote->transaction_id);
        $this->assertStringContainsString('Kalkulator Casio', $buyerNote->title);
        $this->assertStringContainsString('Gerbang Utama', $buyerNote->message);
        $this->assertStringContainsString('Penjual Seklov', $buyerNote->message);
        $this->assertSame(route('transactions.show', $transaction), $buyerNote->target_url);

        Mail::assertQueued(CodReminderMail::class, 2);
        Mail::assertQueued(CodReminderMail::class, fn (CodReminderMail $mail) => $mail->hasTo($buyer->email));
        Mail::assertQueued(CodReminderMail::class, fn (CodReminderMail $mail) => $mail->hasTo($seller->email));

        // Dijalankan lagi: tidak ada pengingat ganda.
        $this->artisan('seklov:pengingat-cod')->expectsOutput('0 transaksi diingatkan.');
        $this->assertSame(2, UserNotification::where('notification_type', 'pengingat_cod')->count());
    }

    public function test_tidak_mengingatkan_jadwal_jauh_lewat_atau_belum_dijadwalkan(): void
    {
        $this->transaction('dijadwalkan', now()->addDays(3));
        $this->transaction('dijadwalkan', now()->subHour());
        $this->transaction('menunggu', now()->addHours(5));
        $this->transaction('dibatalkan', now()->addHours(5));

        $this->artisan('seklov:pengingat-cod')->expectsOutput('0 transaksi diingatkan.');

        $this->assertSame(0, UserNotification::where('notification_type', 'pengingat_cod')->count());
        Mail::assertNothingOutgoing();
    }

    public function test_email_berisi_tiket_cod(): void
    {
        [$transaction, $seller, $buyer] = $this->transaction('dijadwalkan', now()->addDay()->setTime(13, 0));
        $transaction->load(['meetingPoint']);

        $mail = new CodReminderMail($transaction, $buyer, $seller, 'Kalkulator Casio', 'Siapkan uang pas.');

        $mail->assertHasSubject('Pengingat: COD besok pukul 13.00');
        $mail->assertSeeInHtml('Tiket COD #'.$transaction->transaction_id);
        $mail->assertSeeInHtml('13.00');
        $mail->assertSeeInHtml('Gerbang Utama');
        $mail->assertSeeInText('Lihat pesanan');
    }

    public function test_kartu_tiket_tampil_di_halaman_notifikasi_dan_popup(): void
    {
        $at = now()->addHours(20)->startOfMinute();
        [$transaction, , $buyer] = $this->transaction('dijadwalkan', $at);
        $this->artisan('seklov:pengingat-cod');

        $this->actingAs($buyer)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($at->isToday() ? 'HARI INI' : 'BESOK')
            ->assertSee($at->format('H.i'))
            ->assertSee('Lihat pesanan')
            ->assertSee('Chat penjual')
            ->assertSee(route('transactions.chat', $transaction), false);
    }

    public function test_pengingat_terkirim_untuk_jadwal_yang_dipilih_penjual(): void
    {
        [$transaction, $seller] = $this->transaction('menunggu', null);

        $this->actingAs($seller)->post(route('transactions.confirm', $transaction), [
            'jadwal' => now()->addDays(3)->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->artisan('seklov:pengingat-cod');
        Mail::assertNothingOutgoing();

        $this->travel(50)->hours();
        $this->artisan('seklov:pengingat-cod');
        Mail::assertQueued(CodReminderMail::class, 2);
    }

    public function test_cadangan_web_mengirim_pengingat_saat_website_dibuka(): void
    {
        config(['seklov.cod_reminder.web_fallback' => true]);
        $this->transaction('dijadwalkan', now()->addHours(10));

        $this->get('/')->assertOk();

        $this->assertSame(2, UserNotification::where('notification_type', 'pengingat_cod')->count());
    }

    /**
     * @return array{0: Transaction, 1: User, 2: User}
     */
    private function transaction(string $status, $scheduledAt): array
    {
        $seller = $this->user('Penjual Seklov');
        $buyer = $this->user('Pembeli Seklov');
        $category = Category::firstOrCreate(['category_name' => 'Elektronik']);
        $product = Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => $category->category_id,
            'product_name' => 'Kalkulator Casio fx-991ID',
            'description' => 'Kalkulator ilmiah masih normal, lengkap dengan cover.',
            'price' => 150000,
            'condition' => 'Baik',
            'stock' => 1,
            'status' => 'tersedia',
        ]);
        $point = CampusMeetingPoint::firstOrCreate(['campus' => 'UNSIKA', 'point_name' => 'Gerbang Utama'], [
            'address_description' => 'Depan pos satpam',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'meeting_point_id' => $point->meeting_point_id,
            'subtotal_price' => 150000,
            'service_fee' => 0,
            'total_price' => 150000,
            'payment_method' => 'cod',
            'transaction_status' => $status,
            'scheduled_at' => $scheduledAt,
        ]);

        TransactionItem::create([
            'transaction_id' => $transaction->transaction_id,
            'product_id' => $product->product_id,
            'item_name_snapshot' => $product->product_name,
            'quantity' => 1,
            'agreed_price' => 150000,
            'subtotal' => 150000,
        ]);

        return [$transaction, $seller, $buyer];
    }

    private function user(string $name): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => uniqid('user-').'@seklov.test',
            'password' => bcrypt('password'),
            'campus' => 'UNSIKA',
            'cohort' => '2023',
            'is_verified' => true,
            'role' => 'user',
        ]);
    }
}
