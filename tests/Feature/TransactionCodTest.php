<?php

namespace Tests\Feature;

use App\Models\CampusMeetingPoint;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Negotiation;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionCodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-22 10:00:00');
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_checkout_cod(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);

        $this->get(route('transactions.create', $product))
            ->assertRedirect(route('login'));
    }

    public function test_pembeli_dapat_melihat_halaman_checkout_cod_sesuai_figma(): void
    {
        $seller = $this->createUser('Penjual Seller', 'UNSIKA');
        $buyer = $this->createUser('Pembeli Buyer', 'UNSIKA');
        $product = $this->createProduct($seller, [
            'product_name' => 'Rolex Submariner Watch',
            'price' => 49500,
            'stock' => 2,
        ]);

        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama UNSIKA (Area Pos Satpam)',
            'address_description' => 'Depan pos satpam gerbang utama',
            'is_active' => true,
        ]);

        $response = $this->actingAs($buyer)->get(route('transactions.create', [
            'product' => $product,
            'quantity' => 2,
        ]));

        $response->assertOk()
            ->assertSee('Pilih Lokasi COD Kampus')
            ->assertSee('UNSIKA')
            ->assertSee('UBP')
            ->assertSee('Titik Temu Spesifik')
            ->assertSee('Gerbang Utama UNSIKA (Area Pos Satpam)')
            ->assertSee('Pesan / Catatan untuk Penjual')
            ->assertSee('Contoh: Ketemu jam 13.00 WIB setelah kelas...')
            ->assertSee('Produk Dipesan')
            ->assertSee('Rolex Submariner Watch')
            ->assertSee('data-stock-max="2"', false)
            ->assertSee('max="2"', false)
            ->assertSee('Rp49.500')
            ->assertSee('Rp99.000')
            ->assertSee('Metode Pembayaran')
            ->assertSee('COD')
            ->assertSee('Cash On Delivery')
            ->assertSee('Ringkasan Pembayaran')
            ->assertSee('Subtotal Produk')
            ->assertSee('data-stock-max="2"', false)
            ->assertSee('max="2"', false)
            ->assertDontSee('Biaya Layanan')
            ->assertDontSee('Rp2.000')
            ->assertDontSee('Dana ditahan sistem Seklov')
            ->assertSee('Total Bayar')
            ->assertSee('Rp99.000')
            ->assertSee('Bayar &amp; Buat Pesanan', false);

        $this->get(route('transactions.create', [
            'product' => $product,
            'quantity' => 3,
        ]))
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('error', 'Jumlah pembelian melebihi stok yang tersedia.');
    }

    public function test_halaman_detail_membatasi_jumlah_dan_mengirimkan_stok_ke_checkout(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['stock' => 4]);

        $this->actingAs($buyer)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Stok tersedia: 4 unit')
            ->assertSee('max="4"', false)
            ->assertSee(route('transactions.create', ['product' => $product, 'quantity' => 1]), false);
    }

    public function test_penjual_tidak_bisa_membeli_barangnya_sendiri(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);

        $this->actingAs($seller)
            ->get(route('transactions.create', $product))
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('error');
    }

    public function test_pembeli_berhasil_membuat_pesanan_cod(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, [
            'product_name' => 'Rolex Submariner Watch',
            'price' => 49500,
            'stock' => 2,
        ]);

        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama UNSIKA (Area Pos Satpam)',
            'address_description' => 'Pos satpam',
            'is_active' => true,
        ]);

        $response = $this->actingAs($buyer)->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 2,
            'buyer_notes' => 'Ketemu jam 13.00 WIB setelah kelas di pos satpam.',
        ]);

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);
        $response->assertRedirect(route('transactions.show', $transaction));

        $this->assertSame((int) $buyer->user_id, (int) $transaction->buyer_id);
        $this->assertSame((int) $seller->user_id, (int) $transaction->seller_id);
        $this->assertSame('menunggu', $transaction->transaction_status);
        $this->assertSame('cod', $transaction->payment_method);
        $this->assertEquals(99000, (int) $transaction->subtotal_price);
        $this->assertEquals(0, (int) $transaction->service_fee);
        $this->assertEquals(99000, (int) $transaction->total_price);
        $this->assertSame('Ketemu jam 13.00 WIB setelah kelas di pos satpam.', $transaction->buyer_notes);

        // Stok habis setelah semua unit dipesan.
        $this->assertSame('terjual', $product->fresh()->status);
        $this->assertSame(0, $product->fresh()->stock);

        // Ada 1 transaction item
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->transaction_id,
            'product_id' => $product->product_id,
            'quantity' => 2,
            'agreed_price' => 49500,
            'subtotal' => 99000,
        ]);

        // Notifikasi dibuat untuk penjual dan pembeli
        $this->assertDatabaseHas('notifications', [
            'user_id' => $seller->user_id,
            'role' => 'penjual',
            'notification_type' => 'transaksi',
            'title' => 'Pembelian masuk — '.$product->product_name,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $buyer->user_id,
            'role' => 'pembeli',
            'notification_type' => 'transaksi',
            'title' => 'Pesanan berhasil dibuat — '.$product->product_name,
        ]);
    }

    public function test_pesanan_melebihi_stok_ditolak_dan_stok_hanya_berkurang_saat_pesanan_valid(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['stock' => 3]);
        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Kantin Fasilkom',
            'address_description' => 'Area kantin',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->from(route('transactions.create', $product))
            ->post(route('transactions.store'), [
                'product_id' => $product->product_id,
                'meeting_point_id' => $meetingPoint->meeting_point_id,
                'quantity' => 4,
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(3, $product->fresh()->stock);

        $this->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame('tersedia', $product->fresh()->status);
    }

    public function test_checkout_memperhitungkan_harga_nego_yang_disepakati(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, [
            'price' => 100000,
        ]);

        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Kantin Fasilkom',
            'address_description' => 'Area kantin',
            'is_active' => true,
        ]);

        // Buat percakapan dan tawaran yang diterima (Rp 80.000)
        $conversation = Conversation::create([
            'product_id' => $product->product_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
        ]);

        $negotiation = Negotiation::create([
            'conversation_id' => $conversation->conversation_id,
            'sender_id' => $buyer->user_id,
            'offered_price' => 80000,
            'quantity' => 1,
            'status' => 'diterima',
        ]);

        $this->actingAs($buyer)->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 1,
            'negotiation_id' => $negotiation->negotiation_id,
        ]);

        $transaction = Transaction::first();
        $this->assertEquals(80000, (int) $transaction->subtotal_price);
        $this->assertEquals(80000, (int) $transaction->total_price);
    }

    public function test_harga_nego_hanya_berlaku_untuk_satu_transaksi(): void
    {
        [$buyer, $product, $meetingPoint, $offer] = $this->createAcceptedOffer();
        $order = fn (array $data = []) => $this->actingAs($buyer)->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 1,
            ...$data,
        ]);

        $order(['negotiation_id' => $offer->negotiation_id])->assertSessionHasNoErrors();
        $order(['negotiation_id' => $offer->negotiation_id])->assertSessionHasErrors('negotiation_id');
        $this->assertDatabaseCount('transactions', 1);

        $order()->assertSessionHasNoErrors();
        $this->assertSame(
            [80000, 100000],
            Transaction::query()->orderBy('transaction_id')->pluck('total_price')->map(fn ($price) => (int) $price)->all(),
        );

        $this->actingAs($buyer)
            ->get(route('transactions.create', ['product' => $product, 'negotiation_id' => $offer->negotiation_id]))
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('error', 'Harga nego ini sudah dipakai untuk pesanan lain.');
    }

    public function test_harga_nego_bisa_dipakai_lagi_setelah_pesanannya_dibatalkan(): void
    {
        [$buyer, $product, $meetingPoint, $offer] = $this->createAcceptedOffer();
        $data = [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 1,
            'negotiation_id' => $offer->negotiation_id,
        ];

        $this->actingAs($buyer)->post(route('transactions.store'), $data);
        $this->actingAs($buyer)->post(route('transactions.cancel', Transaction::firstOrFail()), ['cancel_reason' => 'berubah_pikiran']);
        $this->assertSame('dibatalkan', Transaction::firstOrFail()->transaction_status);

        $this->actingAs($buyer)->post(route('transactions.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame(80000, (int) Transaction::query()->latest('transaction_id')->firstOrFail()->total_price);
    }

    public function test_potongan_nego_dihitung_untuk_semua_unit(): void
    {
        [$buyer, $product, $meetingPoint, $offer] = $this->createAcceptedOffer();
        $offer->update(['quantity' => 2]);

        $this->actingAs($buyer)->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 2,
            'negotiation_id' => $offer->negotiation_id,
        ]);

        $transaction = Transaction::firstOrFail();
        $this->assertSame(160000, (int) $transaction->total_price);
        $this->assertSame(40000, (int) $transaction->agreed_discount);
    }

    public function test_harga_nego_ditolak_untuk_jumlah_di_atas_tawaran(): void
    {
        [$buyer, $product, $meetingPoint, $offer] = $this->createAcceptedOffer();

        $this->actingAs($buyer)->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 2,
            'negotiation_id' => $offer->negotiation_id,
        ])->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('transactions', 0);

        // Halaman checkout: 1 unit memakai harga nego, 2 unit memakai harga normal.
        $this->get(route('transactions.create', ['product' => $product, 'quantity' => 1]))
            ->assertSee('Harga nego berlaku untuk 1 unit')
            ->assertViewHas('unitPrice', 80000);
        $this->get(route('transactions.create', ['product' => $product, 'quantity' => 2, 'negotiation_id' => $offer->negotiation_id]))
            ->assertDontSee('Harga nego berlaku')
            ->assertDontSee('name="negotiation_id" value="'.$offer->negotiation_id.'"', false)
            ->assertViewHas('unitPrice', 100000);
    }

    /** @return array{0: User, 1: Product, 2: CampusMeetingPoint, 3: Negotiation} */
    private function createAcceptedOffer(): array
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['price' => 100000, 'stock' => 5]);
        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Kantin Fasilkom',
            'address_description' => 'Area kantin',
            'is_active' => true,
        ]);
        $conversation = Conversation::create([
            'product_id' => $product->product_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
        ]);
        $offer = Negotiation::create([
            'conversation_id' => $conversation->conversation_id,
            'sender_id' => $buyer->user_id,
            'offered_price' => 80000,
            'quantity' => 1,
            'status' => 'diterima',
        ]);

        return [$buyer, $product, $meetingPoint, $offer];
    }

    public function test_checkout_menolak_tawaran_nego_milik_barang_lain(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['stock' => 2]);
        $otherProduct = $this->createProduct($seller, ['stock' => 2]);
        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Kantin Fasilkom',
            'address_description' => 'Area kantin',
            'is_active' => true,
        ]);
        $conversation = Conversation::create([
            'product_id' => $otherProduct->product_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
        ]);
        $negotiation = Negotiation::create([
            'conversation_id' => $conversation->conversation_id,
            'sender_id' => $buyer->user_id,
            'offered_price' => 40000,
            'quantity' => 1,
            'status' => 'diterima',
        ]);

        $this->actingAs($buyer)
            ->post(route('transactions.store'), [
                'product_id' => $product->product_id,
                'meeting_point_id' => $meetingPoint->meeting_point_id,
                'quantity' => 1,
                'negotiation_id' => $negotiation->negotiation_id,
            ])
            ->assertSessionHasErrors('negotiation_id');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_rating_tersimpan_tanpa_memberi_poin(): void
    {
        $buyer = $this->createUser('Pembeli');
        $seller = $this->createUser('Penjual');
        $transaction = Transaction::forceCreate([
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'total_price' => 50000,
            'transaction_status' => 'selesai',
        ]);

        $this->actingAs($buyer)
            ->followingRedirects()
            ->post(route('transactions.rating', $transaction), ['rating' => 5, 'review' => 'Ramah'])
            ->assertOk()
            ->assertSee('Rating berhasil dikirim')
            ->assertDontSee('Poin');

        $this->assertDatabaseHas('ratings', [
            'transaction_id' => $transaction->transaction_id,
            'reviewer_id' => $buyer->user_id,
            'reviewed_user_id' => $seller->user_id,
            'stars' => 5,
        ]);
        $this->assertDatabaseCount('reward_records', 0);
    }

    public function test_penjual_dapat_mengonfirmasi_jadwal_cod(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller);
        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama',
            'address_description' => 'Gerbang',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'subtotal_price' => 50000,
            'service_fee' => 0,
            'total_price' => 50000,
            'payment_method' => 'cod',
            'transaction_status' => 'menunggu',
        ]);

        $this->actingAs($seller)
            ->post(route('transactions.confirm', $transaction), ['jadwal' => '2026-12-24T13:30'])
            ->assertRedirect(route('transactions.show', $transaction))
            ->assertSessionHasNoErrors();

        $this->assertSame('dijadwalkan', $transaction->fresh()->transaction_status);
        $this->assertSame('2026-12-24 13:30', $transaction->fresh()->scheduled_at->format('Y-m-d H:i'));
        $this->assertStringContainsString(
            'Kamis, 24 Desember 2026 pukul 13.30 WIB',
            UserNotification::where('user_id', $buyer->user_id)->firstOrFail()->message,
        );
        $this->actingAs($buyer)->get(route('transactions.show', $transaction))
            ->assertSee('Kamis, 24 Desember 2026 pukul 13.30 WIB')
            ->assertDontSee('Ubah jadwal');
    }

    public function test_jadwal_cod_wajib_diisi_dan_harus_waktu_yang_akan_datang(): void
    {
        [$transaction, $seller] = $this->createTransactionWithStatus('menunggu');

        foreach ([null, 'besok sore', ['x'], '2026-12-22T09:00', '2027-06-01T09:00'] as $schedule) {
            $this->actingAs($seller)
                ->from(route('transactions.show', $transaction))
                ->post(route('transactions.confirm', $transaction), ['jadwal' => $schedule])
                ->assertRedirect(route('transactions.show', $transaction))
                ->assertSessionHasErrors('jadwal');
        }

        $this->assertSame('menunggu', $transaction->fresh()->transaction_status);
    }

    public function test_penjual_dapat_mengubah_jadwal_dan_pengingat_dikirim_ulang(): void
    {
        [$transaction, $seller, $buyer] = $this->createTransactionWithStatus('dijadwalkan');
        $transaction->forceFill(['scheduled_at' => now()->addHour(), 'cod_reminder_sent_at' => now()])->save();

        $this->actingAs($buyer)
            ->post(route('transactions.reschedule', $transaction), ['jadwal' => '2026-12-26T10:00'])
            ->assertForbidden();
        $this->actingAs($seller)
            ->post(route('transactions.reschedule', $transaction), ['jadwal' => '2026-12-26T10:00'])
            ->assertRedirect(route('transactions.show', $transaction))
            ->assertSessionHasNoErrors();

        $transaction->refresh();
        $this->assertSame('2026-12-26 10:00', $transaction->scheduled_at->format('Y-m-d H:i'));
        $this->assertNull($transaction->cod_reminder_sent_at);
        $this->assertDatabaseHas('notifications', ['user_id' => $buyer->user_id, 'transaction_id' => $transaction->transaction_id]);
        $this->get(route('transactions.show', $transaction))->assertSee('Ubah jadwal');
    }

    public function test_jadwal_pesanan_yang_belum_dikonfirmasi_atau_selesai_tidak_bisa_diubah(): void
    {
        foreach (['menunggu', 'dibatalkan', 'selesai'] as $status) {
            [$transaction, $seller] = $this->createTransactionWithStatus($status);

            $this->actingAs($seller)
                ->post(route('transactions.reschedule', $transaction), ['jadwal' => '2026-12-26T10:00'])
                ->assertSessionHasErrors('transaction');
        }
    }

    public function test_penjual_atau_pembeli_dapat_menyelesaikan_transaksi_cod(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller);
        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama',
            'address_description' => 'Gerbang',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'subtotal_price' => 50000,
            'service_fee' => 0,
            'total_price' => 50000,
            'payment_method' => 'cod',
            'transaction_status' => 'dijadwalkan',
        ]);

        $this->actingAs($seller)
            ->post(route('transactions.complete', $transaction))
            ->assertRedirect(route('transactions.show', $transaction));

        $this->assertSame('selesai', $transaction->fresh()->transaction_status);
        $this->assertNotNull($transaction->fresh()->completed_at);
    }

    public function test_transaksi_tidak_bisa_diselesaikan_sebelum_jadwal_dikonfirmasi(): void
    {
        foreach (['menunggu', 'dibatalkan'] as $status) {
            [$transaction, $seller, $buyer] = $this->createTransactionWithStatus($status);

            $this->actingAs($buyer)
                ->from(route('transactions.show', $transaction))
                ->post(route('transactions.complete', $transaction))
                ->assertRedirect(route('transactions.show', $transaction))
                ->assertSessionHasErrors('transaction');

            $this->assertSame($status, $transaction->fresh()->transaction_status);
            $this->assertNull($transaction->fresh()->completed_at);
        }
    }

    public function test_jadwal_hanya_bisa_dikonfirmasi_saat_pesanan_menunggu(): void
    {
        foreach (['dibatalkan', 'selesai', 'dijadwalkan'] as $status) {
            [$transaction, $seller] = $this->createTransactionWithStatus($status);

            $this->actingAs($seller)
                ->from(route('transactions.show', $transaction))
                ->post(route('transactions.confirm', $transaction), ['jadwal' => '2026-12-24T13:30'])
                ->assertSessionHasErrors('transaction');

            $this->assertSame($status, $transaction->fresh()->transaction_status);
        }
    }

    public function test_rating_ditolak_untuk_transaksi_yang_belum_selesai(): void
    {
        [$transaction, $seller, $buyer] = $this->createTransactionWithStatus('menunggu');

        $this->actingAs($buyer)->post(route('transactions.complete', $transaction));
        $this->actingAs($buyer)->post(route('transactions.rating', $transaction), ['rating' => 1]);

        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_pesanan_dapat_dibatalkan_dan_produk_kembali_tersedia(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['status' => 'terjual', 'stock' => 0]);
        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama',
            'address_description' => 'Gerbang',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'subtotal_price' => 50000,
            'service_fee' => 0,
            'total_price' => 50000,
            'payment_method' => 'cod',
            'transaction_status' => 'menunggu',
        ]);

        $transaction->items()->create([
            'product_id' => $product->product_id,
            'quantity' => 1,
            'agreed_price' => 50000,
            'subtotal' => 50000,
        ]);

        $this->actingAs($buyer)
            ->post(route('transactions.cancel', $transaction), ['cancel_reason' => 'jadwal'])
            ->assertRedirect(route('transactions.show', $transaction));

        $this->assertSame('dibatalkan', $transaction->fresh()->transaction_status);
        $this->assertSame('tersedia', $product->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $seller->user_id,
            'product_id' => $product->product_id,
            'role' => 'penjual',
            'notification_type' => 'transaksi',
            'title' => 'Pesanan dibatalkan — '.$product->product_name,
        ]);

        $this->actingAs($seller)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pesanan dibatalkan — '.$product->product_name);

        $this->post(route('transactions.cancel', $transaction), ['cancel_reason' => 'jadwal'])
            ->assertSessionHasErrors('transaction');
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_pihak_lain_diberi_tahu_saat_pesanan_dibatalkan(): void
    {
        [$transaction, $seller, $buyer] = $this->createTransactionWithStatus('dijadwalkan');
        $this->actingAs($seller)->post(route('transactions.cancel', $transaction), ['cancel_reason' => 'rusak'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $buyer->user_id,
            'transaction_id' => $transaction->transaction_id,
            'role' => 'pembeli',
            'message' => 'Penjual membatalkan pesanan untuk "Barang". Alasan: Barang rusak atau tidak layak dijual. Kamu tidak perlu datang ke titik COD.',
        ]);

        [$transaction, $seller, $buyer] = $this->createTransactionWithStatus('menunggu');
        $admin = $this->createUser('Nama Admin');
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->post(route('transactions.cancel', $transaction), ['cancel_reason' => 'laporan']);

        $messages = UserNotification::where('transaction_id', $transaction->transaction_id)->pluck('message', 'user_id');
        $this->assertEqualsCanonicalizing([$seller->user_id, $buyer->user_id], $messages->keys()->all());
        $this->assertTrue($messages->every(fn ($message) => str_starts_with($message, 'Admin Seklov membatalkan')));
    }

    public function test_penjual_diberi_tahu_barangnya_tayang_lagi_setelah_pembeli_membatalkan(): void
    {
        [$seller, $buyer, $product, $transaction] = $this->buatTransaksiLewatCheckout();
        $this->assertSame('terjual', $product->fresh()->status);

        $this->actingAs($buyer)->post(route('transactions.cancel', $transaction), ['cancel_reason' => 'jadwal']);

        $this->assertSame('tersedia', $product->fresh()->status);
        $this->assertStringEndsWith(
            'Stoknya dikembalikan dan barangnya tayang lagi.',
            UserNotification::where('user_id', $seller->user_id)->latest('notification_id')->firstOrFail()->message,
        );
    }

    public function test_pembatalan_wajib_memakai_alasan_yang_sesuai_perannya(): void
    {
        [$transaction, $seller, $buyer] = $this->createTransactionWithStatus('dijadwalkan');
        $url = route('transactions.cancel', $transaction);

        $this->actingAs($buyer)->post($url)->assertSessionHasErrors('cancel_reason');
        $this->post($url, ['cancel_reason' => 'sudah_terjual'])->assertSessionHasErrors('cancel_reason');
        $this->post($url, ['cancel_reason' => ['jadwal']])->assertSessionHasErrors('cancel_reason');
        $this->post($url, ['cancel_reason' => 'lainnya', 'cancel_note' => '   '])->assertSessionHasErrors('cancel_note');
        $this->post($url, ['cancel_reason' => 'lainnya', 'cancel_note' => str_repeat('a', 201)])->assertSessionHasErrors('cancel_note');
        $this->actingAs($this->createUser('Orang Luar'))->post($url, ['cancel_reason' => 'jadwal'])->assertForbidden();

        $this->assertSame('dijadwalkan', $transaction->fresh()->transaction_status);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_alasan_pembatalan_terlihat_oleh_pihak_lain(): void
    {
        [$transaction, $seller, $buyer] = $this->createTransactionWithStatus('menunggu');
        $this->actingAs($buyer)->get(route('transactions.show', $transaction))
            ->assertSee('Penjual tidak membalas')
            ->assertDontSee('Barang sudah terjual di tempat lain');

        $this->post(route('transactions.cancel', $transaction), [
            'cancel_reason' => 'lainnya',
            'cancel_note' => "Ada <b>keperluan</b>\n mendadak.",
        ])->assertSessionHasNoErrors();

        $transaction->refresh();
        $this->assertSame('pembeli', $transaction->cancelled_by);
        $this->assertSame('Ada <b>keperluan</b> mendadak.', $transaction->cancel_reason);
        $this->assertStringContainsString(
            'Alasan: Ada <b>keperluan</b> mendadak. ',
            UserNotification::where('user_id', $seller->user_id)->firstOrFail()->message.' ',
        );

        $this->actingAs($seller);
        foreach ([route('transactions.show', $transaction), route('transactions.index', ['tab' => 'penjualan'])] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('Dibatalkan oleh pembeli')
                ->assertSee('Ada <b>keperluan</b> mendadak.');
        }

        $admin = $this->createUser('Admin');
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get(route('admin.dashboard', ['bagian' => 'transaksi']))
            ->assertOk()
            ->assertSee('Dibatalkan oleh pembeli: Ada <b>keperluan</b> mendadak.');
    }

    public function test_pesanan_lama_yang_batal_tanpa_alasan_tetap_bisa_dibuka(): void
    {
        [$transaction, , $buyer] = $this->createTransactionWithStatus('dibatalkan');

        $this->actingAs($buyer)->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertDontSee('Alasan:');
    }

    public function test_tombol_batal_tetap_ada_setelah_jadwal_dikonfirmasi(): void
    {
        foreach (['menunggu' => true, 'dijadwalkan' => true, 'selesai' => false, 'dibatalkan' => false] as $status => $visible) {
            [$transaction, , $buyer] = $this->createTransactionWithStatus($status);
            $response = $this->actingAs($buyer)->get(route('transactions.show', $transaction))->assertOk();

            $visible ? $response->assertSee('Batalkan Pesanan') : $response->assertDontSee('Batalkan Pesanan');
        }
    }

    public function test_cod_baru_bisa_diselesaikan_mulai_satu_jam_sebelum_jadwal(): void
    {
        [$transaction, , $buyer] = $this->createTransactionWithStatus('dijadwalkan');
        $transaction->update(['scheduled_at' => '2026-12-24 13:30:00']);
        $complete = route('transactions.complete', $transaction);

        $this->travelTo('2026-12-24 12:29:00');
        $this->actingAs($buyer)->get(route('transactions.show', $transaction))
            ->assertDontSee($complete, false)
            ->assertSee('muncul mulai Kamis, 24 Desember 2026 pukul 12.30 WIB');
        $this->post($complete)->assertSessionHasErrors('transaction');
        $this->assertSame('dijadwalkan', $transaction->fresh()->transaction_status);

        $this->travelTo('2026-12-24 12:30:00');
        $this->get(route('transactions.show', $transaction))->assertSee($complete, false);
        $this->post($complete)->assertSessionHasNoErrors();
        $this->assertSame('selesai', $transaction->fresh()->transaction_status);
    }

    public function test_daftar_transaksi_menampilkan_pembelian_dan_penjualan(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller);
        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama',
            'address_description' => 'Gerbang',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'subtotal_price' => 50000,
            'service_fee' => 0,
            'total_price' => 50000,
            'payment_method' => 'cod',
            'transaction_status' => 'menunggu',
        ]);

        $transaction->items()->create([
            'product_id' => $product->product_id,
            'quantity' => 1,
            'agreed_price' => 50000,
            'subtotal' => 50000,
        ]);

        // Buyer sees purchase
        $this->actingAs($buyer)->get(route('transactions.index', ['tab' => 'pembelian']))
            ->assertOk()
            ->assertSee('Daftar Transaksi COD')
            ->assertSee('Pembelian Saya')
            ->assertSee('Pesanan #'.$transaction->transaction_id)
            ->assertSee('Hubungi Penjual')
            ->assertSee(route('transactions.chat', $transaction), false);

        // Seller sees sale
        $this->actingAs($seller)->get(route('transactions.index', ['tab' => 'penjualan']))
            ->assertOk()
            ->assertSee('Penjualan Saya')
            ->assertSee('Pesanan #'.$transaction->transaction_id)
            ->assertSee('Hubungi Pembeli')
            ->assertSee(route('transactions.chat', $transaction), false)
            // Hubungi pembeli lewat chat, bukan email pembeli.
            ->assertDontSee('mailto:'.$buyer->email, false);
    }

    public function test_pembeli_dan_penjual_membuka_chat_dari_transaksi_tanpa_percakapan_ganda(): void
    {
        [$seller, $buyer, $product, $transaction] = $this->buatTransaksiLewatCheckout();

        $this->assertDatabaseCount('conversations', 0);

        $this->actingAs($buyer)->get(route('transactions.chat', $transaction))
            ->assertRedirect();
        $conversation = Conversation::first();
        $this->assertNotNull($conversation);
        $this->assertSame((int) $product->product_id, (int) $conversation->product_id);
        $this->assertSame((int) $buyer->user_id, (int) $conversation->buyer_id);
        $this->assertSame((int) $seller->user_id, (int) $conversation->seller_id);

        $this->actingAs($seller)->get(route('transactions.chat', $transaction))
            ->assertRedirect(route('chat.show', $conversation));
        $this->actingAs($buyer)->get(route('transactions.chat', $transaction))
            ->assertRedirect(route('chat.show', $conversation));

        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_user_lain_tidak_bisa_membuka_chat_transaksi(): void
    {
        [, , , $transaction] = $this->buatTransaksiLewatCheckout();
        $outsider = $this->createUser('Orang Lain');

        $this->actingAs($outsider)->get(route('transactions.chat', $transaction))
            ->assertForbidden();
        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_notifikasi_transaksi_mengarah_ke_chat_bukan_edit_produk(): void
    {
        [$seller, $buyer, $product, $transaction] = $this->buatTransaksiLewatCheckout();

        $sellerNotification = UserNotification::where('user_id', $seller->user_id)
            ->where('notification_type', 'transaksi')
            ->firstOrFail();
        $buyerNotification = UserNotification::where('user_id', $buyer->user_id)
            ->where('notification_type', 'transaksi')
            ->firstOrFail();

        $this->actingAs($seller);
        $this->assertSame(route('transactions.chat', $transaction), $sellerNotification->target_url);
        $this->assertNotSame(route('products.edit', $product), $sellerNotification->target_url);

        $this->actingAs($buyer);
        $this->assertSame(route('transactions.chat', $transaction), $buyerNotification->target_url);
    }

    public function test_notifikasi_transaksi_menyimpan_transaksinya_sendiri(): void
    {
        [$seller, $buyer, , $transaction] = $this->buatTransaksiLewatCheckout();
        $this->actingAs($seller)->post(route('transactions.confirm', $transaction), ['jadwal' => '2026-12-24T13:30']);
        $this->travelTo('2026-12-24 13:30:00');
        $this->actingAs($buyer)->post(route('transactions.complete', $transaction));

        $this->assertSame(
            [$transaction->transaction_id],
            UserNotification::where('notification_type', 'transaksi')->distinct()->pluck('transaction_id')->all(),
        );
        $this->assertSame(5, UserNotification::where('notification_type', 'transaksi')->count());
    }

    public function test_notifikasi_transaksi_tanpa_transaksi_mengarah_ke_daftar_transaksi(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);

        $notification = UserNotification::create([
            'user_id' => $seller->user_id,
            'product_id' => $product->product_id,
            'role' => 'penjual',
            'notification_type' => 'transaksi',
            'title' => 'Pembelian masuk',
            'message' => 'Contoh',
        ]);

        $this->actingAs($seller);
        $this->assertSame(route('transactions.index', ['tab' => 'penjualan']), $notification->target_url);
    }

    /**
     * @return array{0: User, 1: User, 2: Product, 3: Transaction}
     */
    private function buatTransaksiLewatCheckout(): array
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['stock' => 1]);
        $meetingPoint = CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama',
            'address_description' => 'Pos satpam',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 1,
        ]);

        return [$seller, $buyer, $product, Transaction::firstOrFail()];
    }

    private function createUser(string $name = 'User', string $campus = 'UNSIKA'): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => uniqid('user-').'@seklov.test',
            'password' => bcrypt('password'),
            'campus' => $campus,
            'cohort' => '2023',
            'is_verified' => true,
            'role' => 'user',
        ]);
    }

    private function createProduct(User $seller, array $attributes = []): Product
    {
        $category = Category::firstOrCreate(['category_name' => 'Aksesoris']);

        return Product::create(array_merge([
            'seller_id' => $seller->user_id,
            'category_id' => $category->category_id,
            'product_name' => 'Barang Preloved',
            'description' => 'Deskripsi barang preloved siap COD kampus.',
            'price' => 50000,
            'condition' => 'Baik',
            'stock' => 5,
            'status' => 'tersedia',
        ], $attributes));
    }

    /**
     * @return array{0: Transaction, 1: User, 2: User}
     */
    private function createTransactionWithStatus(string $status): array
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $meetingPoint = CampusMeetingPoint::firstOrCreate([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama',
        ], [
            'address_description' => 'Gerbang',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'subtotal_price' => 50000,
            'service_fee' => 0,
            'total_price' => 50000,
            'payment_method' => 'cod',
            'transaction_status' => $status,
        ]);

        return [$transaction, $seller, $buyer];
    }
}
