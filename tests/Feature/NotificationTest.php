<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Negotiation;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\NegotiationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_halaman_notifikasi(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_dapat_melihat_halaman_pusat_notifikasi_dengan_item_dan_desain_figma(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $category = Category::create(['category_name' => 'Fashion']);

        $product = Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => $category->category_id,
            'product_name' => 'Nike Court Version LO NN Original',
            'description' => 'Sepatu sneakers original kampus masih bagus.',
            'price' => 850000,
            'condition' => 'Baik',
            'status' => 'tersedia',
        ]);

        $conversation = Conversation::create([
            'product_id' => $product->product_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
        ]);

        $negotiation = Negotiation::create([
            'conversation_id' => $conversation->conversation_id,
            'sender_id' => $buyer->user_id,
            'offered_price' => 800000,
            'quantity' => 1,
            'status' => 'menunggu',
            'created_at' => now()->subHour(),
        ]);

        $notification = UserNotification::create([
            'user_id' => $seller->user_id,
            'product_id' => $product->product_id,
            'negotiation_id' => $negotiation->negotiation_id,
            'role' => 'penjual',
            'notification_type' => 'negosiasi',
            'title' => '✅ Penawaran masuk — '.$product->product_name,
            'message' => 'Pembeli menawar Nike Court Version LO NN Original',
            'offered_price' => 800000,
            'original_price' => 850000,
            'is_read' => false,
            'created_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($seller)->get(route('notifications.index'));

        $response->assertOk()
            ->assertSee('Pusat Notifikasi')
            ->assertSee('Semua')
            ->assertSee('Belum dibaca')
            ->assertSee('Penjual')
            ->assertSee('Pembeli')
            ->assertSee('Penawaran masuk')
            ->assertDontSee('✅')
            ->assertSee('Nike Court Version LO NN Original')
            ->assertSee('Pembeli menawar Nike Court Version LO NN Original')
            ->assertSee('data-unread-dot', false)
            ->assertSee('data-chat-link', false);
    }

    public function test_navbar_menampilkan_tombol_pusat_notifikasi_dan_badge_belum_dibaca(): void
    {
        $user = $this->createUser('Mahasiswa');

        // Belum ada notifikasi
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('data-notification-trigger', false)
            ->assertSee('data-notification-dialog', false)
            ->assertSee('hidden', false);

        // Tambah notifikasi unread
        UserNotification::create([
            'user_id' => $user->user_id,
            'role' => 'penjual',
            'notification_type' => 'negosiasi',
            'title' => 'Notifikasi test',
            'message' => 'Contoh notifikasi unread',
            'is_read' => false,
        ]);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('data-notification-badge', false)
            ->assertSeeText('1');
    }

    public function test_user_dapat_menandai_notifikasi_sebagai_dibaca(): void
    {
        $user = $this->createUser('User Satu');

        $notification = UserNotification::create([
            'user_id' => $user->user_id,
            'role' => 'penjual',
            'notification_type' => 'negosiasi',
            'title' => 'Notifikasi test baca',
            'message' => 'Pesan tawaran',
            'is_read' => false,
        ]);

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification), [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'unread_count' => 0,
            ]);

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_user_tidak_dapat_menandai_notifikasi_milik_user_lain(): void
    {
        $owner = $this->createUser('Pemilik');
        $other = $this->createUser('Orang Lain');

        $notification = UserNotification::create([
            'user_id' => $owner->user_id,
            'role' => 'penjual',
            'notification_type' => 'negosiasi',
            'title' => 'Notifikasi milik pemilik',
            'message' => 'Pesan tawaran',
            'is_read' => false,
        ]);

        $this->actingAs($other)
            ->patch(route('notifications.read', $notification))
            ->assertForbidden();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_user_dapat_menandai_semua_notifikasi_sebagai_dibaca(): void
    {
        $user = $this->createUser('User Satu');

        UserNotification::create([
            'user_id' => $user->user_id,
            'role' => 'penjual',
            'notification_type' => 'negosiasi',
            'title' => 'Notif 1',
            'message' => 'Pesan 1',
            'is_read' => false,
        ]);

        UserNotification::create([
            'user_id' => $user->user_id,
            'role' => 'pembeli',
            'notification_type' => 'negosiasi',
            'title' => 'Notif 2',
            'message' => 'Pesan 2',
            'is_read' => false,
        ]);

        $this->actingAs($user)
            ->post(route('notifications.readAll'), [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'unread_count' => 0,
            ]);

        $this->assertSame(0, $user->notifications()->where('is_read', false)->count());
    }

    public function test_alur_negosiasi_otomatis_memperbarui_notifikasi_dengan_harga_dan_produk(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $category = Category::create(['category_name' => 'Elektronik']);

        $product = Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => $category->category_id,
            'product_name' => 'Rolex TDR-3000',
            'description' => 'Jam tangan mewah kondisi mulus.',
            'price' => 12000000,
            'condition' => 'Baik',
            'status' => 'tersedia',
        ]);

        $service = app(NegotiationService::class);

        // Buyer creates offer
        $offer = $service->createOffer($buyer, $product, 8000000);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $seller->user_id,
            'product_id' => $product->product_id,
            'negotiation_id' => $offer->negotiation_id,
            'role' => 'penjual',
            'notification_type' => 'negosiasi',
            'title' => 'Penawaran masuk — '.$product->product_name,
            'offered_price' => 8000000,
            'original_price' => 12000000,
            'is_read' => false,
        ]);

        // Seller accepts offer
        $service->acceptOffer($seller, $offer);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $buyer->user_id,
            'product_id' => $product->product_id,
            'negotiation_id' => $offer->negotiation_id,
            'role' => 'pembeli',
            'notification_type' => 'negosiasi',
            'title' => 'Penawaran diterima — '.$product->product_name,
            'offered_price' => 8000000,
            'original_price' => 12000000,
            'is_read' => false,
        ]);
    }

    public function test_jumlah_query_halaman_tidak_bertambah_mengikuti_jumlah_notifikasi(): void
    {
        $user = $this->createUser('Penjual');
        $product = $this->createProduct($user);
        $this->createNotifications($user, 5, ['product_id' => $product->product_id, 'notification_type' => 'transaksi', 'transaction_id' => $this->createTransaction($user, $product)->transaction_id]);
        $this->actingAs($user);

        $this->get(route('home')); // isi cache kategori
        $before = $this->countQueries(fn () => $this->get(route('home'))->assertOk());
        $this->createNotifications($user, 40, ['product_id' => $product->product_id, 'notification_type' => 'transaksi', 'transaction_id' => $this->createTransaction($user, $product)->transaction_id]);
        $after = $this->countQueries(fn () => $this->get(route('home'))->assertOk());

        $this->assertSame($before, $after);
        $this->assertLessThan(20, $this->countQueries(fn () => $this->get(route('notifications.index'))->assertOk()));
    }

    public function test_popup_memuat_notifikasi_terbaru_per_peran_dan_badge_menghitung_semua(): void
    {
        $user = $this->createUser('Mahasiswa');
        $this->createNotifications($user, 1, ['role' => 'pembeli', 'title' => 'Kabar pembeli lama']);
        $this->createNotifications($user, 20, ['role' => 'penjual', 'title' => 'Kabar penjual']);

        $html = $this->actingAs($user)->get(route('home'))->assertSee('Kabar pembeli lama')->getContent();

        $this->assertSame(15, substr_count($html, 'Kabar penjual'));
        $this->assertStringContainsString('9+', $html);
    }

    public function test_halaman_notifikasi_dipaginasi_dan_difilter_di_server(): void
    {
        $user = $this->createUser('Mahasiswa');
        $this->createNotifications($user, 25, ['notification_type' => 'transaksi', 'title' => 'Kabar transaksi', 'is_read' => true]);
        $this->createNotifications($user, 1, ['notification_type' => 'negosiasi', 'title' => 'Kabar tawaran']);
        $this->createNotifications($user, 1, ['role' => 'pembeli', 'notification_type' => 'transaksi', 'title' => 'Kabar pembelian']);
        $this->actingAs($user);
        $titles = fn (array $query) => $this->get(route('notifications.index', $query))->assertOk()
            ->viewData('notifications')->pluck('title')->countBy()->all();

        $this->assertSame(['Kabar tawaran' => 1, 'Kabar transaksi' => 19], $titles(['peran' => 'penjual']));
        $this->assertSame(['Kabar transaksi' => 6], $titles(['peran' => 'penjual', 'page' => 2]));
        $this->assertSame(['Kabar tawaran' => 1], $titles(['peran' => 'penjual', 'jenis' => 'negosiasi']));
        $this->assertSame(['Kabar tawaran' => 1], $titles(['peran' => 'penjual', 'status' => 'belum_dibaca']));
        $this->assertSame(['Kabar pembelian' => 1], $titles(['peran' => 'pembeli']));
        // Parameter ngawur diabaikan, tidak membuat halaman error.
        $this->assertSame(['Kabar pembelian' => 1], $titles(['peran' => ['x'], 'jenis' => 'x']));
    }

    public function test_halaman_notifikasi_membuka_peran_pembeli_kalau_belum_pernah_berjualan(): void
    {
        $user = $this->createUser('Mahasiswa');
        $this->createNotifications($user, 1, ['role' => 'pembeli', 'title' => 'Kabar pembelian']);

        $notifications = $this->actingAs($user)->get(route('notifications.index'))->viewData('notifications');

        $this->assertSame(['Kabar pembelian'], $notifications->pluck('title')->all());
    }

    public function test_migrasi_mengisi_transaksi_pada_notifikasi_lama(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);
        $this->createTransaction($seller, $product);
        $latest = $this->createTransaction($seller, $product);
        $this->createNotifications($seller, 1, ['product_id' => $product->product_id, 'notification_type' => 'transaksi', 'title' => 'Lama']);
        $this->createNotifications($seller, 1, ['product_id' => $product->product_id, 'notification_type' => 'favorit', 'title' => 'Favorit']);

        (require database_path('migrations/2026_12_22_000100_fill_transaction_id_on_notifications.php'))->up();

        $this->assertSame($latest->transaction_id, UserNotification::where('title', 'Lama')->value('transaction_id'));
        $this->assertNull(UserNotification::where('title', 'Favorit')->value('transaction_id'));
    }

    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /** @param array<string, mixed> $attributes */
    private function createNotifications(User $user, int $count, array $attributes = []): void
    {
        for ($i = 0; $i < $count; $i++) {
            UserNotification::create($attributes + [
                'user_id' => $user->user_id,
                'role' => 'penjual',
                'notification_type' => 'negosiasi',
                'title' => 'Notifikasi',
                'message' => 'Contoh',
            ]);
        }
    }

    private function createProduct(User $seller): Product
    {
        return Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => Category::firstOrCreate(['category_name' => 'Fashion'])->category_id,
            'product_name' => 'Jaket Kampus',
            'description' => 'Jaket kampus yang masih layak pakai.',
            'price' => 100000,
            'condition' => 'Baik',
            'stock' => 5,
            'status' => 'tersedia',
        ]);
    }

    private function createTransaction(User $seller, Product $product): Transaction
    {
        $transaction = Transaction::create([
            'buyer_id' => $this->createUser('Pembeli')->user_id,
            'seller_id' => $seller->user_id,
            'subtotal_price' => 100000,
            'total_price' => 100000,
            'payment_method' => 'cod',
            'transaction_status' => 'menunggu',
        ]);
        $transaction->items()->create([
            'product_id' => $product->product_id,
            'quantity' => 1,
            'agreed_price' => 100000,
            'subtotal' => 100000,
        ]);

        return $transaction;
    }

    private function createUser(string $name = 'User'): User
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
