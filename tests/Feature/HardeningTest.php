<?php

namespace Tests\Feature;

use App\Exports\SellerTransactionsExport;
use App\Models\CampusMeetingPoint;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\WishlistRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_yang_diblokir_tidak_bisa_menawar_atau_memesan(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller);
        $cartItem = CartItem::create(['user_id' => $buyer->user_id, 'product_id' => $product->product_id, 'quantity' => 1]);
        $point = $this->createMeetingPoint();
        UserBlock::create(['blocker_id' => $seller->user_id, 'blocked_id' => $buyer->user_id]);
        $this->actingAs($buyer);

        $this->post(route('negotiations.store', $product), ['offered_price' => 90000])->assertSessionHasErrors('offered_price');
        $this->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $point->meeting_point_id,
            'quantity' => 1,
            'buyer_notes' => 'Balas dong',
        ])->assertSessionHasErrors('product_id');
        $this->post(route('cart.place-order'), [
            'items' => [$cartItem->cart_item_id],
            'meeting_point_id' => $point->meeting_point_id,
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('negotiations', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_pengguna_yang_diblokir_tidak_bisa_menawarkan_barang_wishlist(): void
    {
        $owner = $this->createUser('Pemilik');
        $seller = $this->createUser('Penjual');
        $wishlist = WishlistRequest::create([
            'user_id' => $owner->user_id,
            'category_id' => Category::firstOrCreate(['category_name' => 'Fashion'])->category_id,
            'item_name' => 'Kalkulator',
            'condition' => 'Baik',
            'budget' => 60000,
            'status' => 'aktif',
            'expired_at' => now()->addWeek(),
        ]);
        $conversation = Conversation::create([
            'wishlist_request_id' => $wishlist->request_id,
            'buyer_id' => $owner->user_id,
            'seller_id' => $seller->user_id,
        ]);
        UserBlock::create(['blocker_id' => $owner->user_id, 'blocked_id' => $seller->user_id]);

        $this->actingAs($seller)
            ->post(route('wishlist-deals.store', $conversation), ['offered_price' => 50000])
            ->assertSessionHasErrors('offered_price');
        $this->assertDatabaseCount('negotiations', 0);
    }

    public function test_sesi_lain_keluar_setelah_password_diganti(): void
    {
        $user = $this->createUser('Mahasiswa');
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->get(route('notifications.index'))->assertOk();

        $user->forceFill(['password' => Hash::make('password-baru')])->save();
        Auth::forgetGuards();

        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_csp_hanya_mengizinkan_skrip_bernonce(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller);
        $transaction = $this->createTransaction($buyer, $seller, $product);
        $transaction->update(['transaction_status' => 'selesai']);
        $admin = $this->createUser('Admin');
        $admin->forceFill(['role' => 'admin'])->save();

        $pages = [
            [null, ['/', '/login', '/register', '/admin/login', '/bantuan', '/halaman-yang-tidak-ada', route('products.show', $product)]],
            [$buyer, [route('transactions.show', $transaction), route('wishlist.index'), route('wishlist.create'), route('chat.index'), route('store.show', $seller)]],
            [$seller, [route('products.edit', $product), route('products.create'), route('profile.me')]],
            [$admin, ['/admin', '/admin?bagian=titik-cod', '/admin?bagian=produk', '/admin?bagian=pengguna', '/admin?bagian=laporan']],
        ];

        $nonces = [];
        foreach ($pages as [$user, $urls]) {
            $user ? $this->actingAs($user) : null;

            foreach ($urls as $url) {
                $response = $this->get($url);
                $policy = (string) $response->headers->get('Content-Security-Policy');
                $this->assertSame(1, preg_match("/script-src 'self' 'nonce-(\w+)';/", $policy, $match), $url);
                $nonces[] = $match[1];

                preg_match_all('/<script\b[^>]*>/', $response->getContent(), $scripts);
                foreach ($scripts[0] as $script) {
                    $this->assertStringContainsString('nonce="'.$match[1].'"', $script, $url);
                }
                $this->assertDoesNotMatchRegularExpression('/<[^>]+\son[a-z]+=["\']|javascript:/i', $response->getContent(), $url);
            }
        }

        $this->assertSame($nonces, array_unique($nonces));
    }

    public function test_database_menolak_rating_dan_percakapan_ganda(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $transaction = $this->createTransaction($buyer, $seller, $product = $this->createProduct($seller));
        $rating = ['transaction_id' => $transaction->transaction_id, 'reviewer_id' => $buyer->user_id, 'reviewed_user_id' => $seller->user_id, 'stars' => 5];
        $conversation = ['product_id' => $product->product_id, 'buyer_id' => $buyer->user_id, 'seller_id' => $seller->user_id];

        foreach (['ratings' => $rating, 'conversations' => $conversation] as $table => $row) {
            DB::table($table)->insert($row);
            $this->assertThrows(fn () => DB::table($table)->insert($row), UniqueConstraintViolationException::class);
        }

        // Migrasinya berhenti sebelum mengubah apa pun kalau masih ada data ganda.
        $migration = require database_path('migrations/2026_12_23_000000_add_unique_indexes_to_ratings_and_conversations.php');
        $migration->down();
        DB::table('conversations')->insert($conversation);
        $this->assertThrows(fn () => $migration->up(), RuntimeException::class);
        DB::table('ratings')->insert($rating);

        $this->artisan('seklov:cek-data')
            ->expectsOutput('Rating ganda: 1')
            ->expectsOutput('Percakapan ganda: 1')
            ->expectsOutput('Akun Google yang password-nya perlu diganti: 0');
    }

    public function test_hanya_akun_google_yang_belum_pernah_otp_yang_diganti_passwordnya(): void
    {
        $accounts = [];
        foreach (['mencurigakan', 'sudah-otp', 'daftar-google', 'sudah-reset', 'tanpa-google'] as $case) {
            $user = $accounts[$case] = $this->createUser($case);
            $user->forceFill(['google_id' => $case === 'tanpa-google' ? null : $case])->save();

            if ($case !== 'daftar-google') {
                DB::table('email_verifications')->insert([
                    'user_id' => $user->user_id, 'token' => 'x', 'expires_at' => now(),
                    'verified_at' => $case === 'sudah-otp' ? now() : null,
                ]);
            }
            if ($case === 'sudah-reset') {
                DB::table('password_resets')->insert(['user_id' => $user->user_id, 'token' => 'x', 'expires_at' => now(), 'used_at' => now()]);
            }
        }

        $this->artisan('seklov:cek-data')->expectsOutput('Akun Google yang password-nya perlu diganti: 1');
        $this->artisan('seklov:amankan-akun-google')->expectsOutput('1 akun diamankan.');

        foreach ($accounts as $case => $user) {
            $this->assertSame($case !== 'mencurigakan', Hash::check('password', $user->fresh()->password), $case);
        }
    }

    public function test_kiriman_beruntun_dibatasi_per_pengguna(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $conversation = Conversation::create([
            'product_id' => $this->createProduct($seller)->product_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
        ]);
        $send = fn (User $user) => $this->actingAs($user)->postJson(route('chat.store', $conversation), ['message_text' => 'Halo']);

        foreach (range(1, 30) as $i) {
            $send($buyer)->assertCreated();
        }

        $send($buyer)->assertStatus(429)->assertJson(['message' => 'Terlalu banyak kiriman. Tunggu sebentar lalu coba lagi.']);
        $send($seller)->assertCreated();
    }

    public function test_nama_di_file_ekspor_tidak_dibaca_sebagai_rumus(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('=HYPERLINK("http://jahat.test","klik")');
        $this->createTransaction($buyer, $seller, $this->createProduct($seller, '=1+1'));

        $path = tempnam(sys_get_temp_dir(), 'ekspor').'.xlsx';
        file_put_contents($path, Excel::raw(new SellerTransactionsExport($seller->user_id), ExcelFormat::XLSX));
        Cell::setValueBinder(new DefaultValueBinder); // pembaca file memakai aturan bawaan, bukan aturan ekspor
        $sheet = IOFactory::load($path)->getActiveSheet();
        unlink($path);

        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
        $this->assertSame('=1+1', $sheet->getCell('C2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E2')->getDataType());
        // Angka tetap angka supaya bisa dijumlahkan.
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('I2')->getDataType());
    }

    public function test_admin_mengarsipkan_barang_yang_punya_chat_atau_laporan(): void
    {
        $admin = $this->createUser('Admin');
        $admin->forceFill(['role' => 'admin'])->save();
        $product = $this->createProduct($this->createUser('Penjual'));
        ProductReport::create(['product_id' => $product->product_id, 'reporter_id' => $this->createUser('Pelapor')->user_id, 'reason' => 'penipuan', 'status' => 'baru']);
        $clean = $this->createProduct($this->createUser('Penjual Lain'));

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product));
        $this->delete(route('admin.products.destroy', $clean));

        $this->assertSame('diarsipkan', $product->fresh()->status);
        $this->assertDatabaseCount('product_reports', 1);
        $this->assertNull($clean->fresh());
    }

    public function test_header_keamanan_dikirim_di_setiap_halaman(): void
    {
        $this->get('https://localhost/')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Strict-Transport-Security', 'max-age=2592000');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    private function createUser(string $name): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => uniqid('user-').'@student.unsika.ac.id',
            'password' => 'password',
            'campus' => 'UNSIKA',
            'cohort' => '2023',
            'is_verified' => true,
            'role' => 'user',
        ]);
    }

    private function createProduct(User $seller, string $name = 'Jaket Kampus'): Product
    {
        return Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => Category::firstOrCreate(['category_name' => 'Fashion'])->category_id,
            'product_name' => $name,
            'description' => 'Barang kampus yang masih layak digunakan.',
            'price' => 100000,
            'condition' => 'Baik',
            'stock' => 2,
            'is_negotiable' => true,
            'status' => 'tersedia',
        ]);
    }

    private function createMeetingPoint(): CampusMeetingPoint
    {
        return CampusMeetingPoint::create([
            'campus' => 'UNSIKA',
            'point_name' => 'Gerbang Utama',
            'address_description' => 'Pos satpam',
            'is_active' => true,
        ]);
    }

    private function createTransaction(User $buyer, User $seller, Product $product): Transaction
    {
        $transaction = Transaction::create([
            'buyer_id' => $buyer->user_id,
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
}
