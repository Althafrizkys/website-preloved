<?php

namespace Tests\Feature;

use App\Models\CampusMeetingPoint;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_bisa_melaporkan_barang_sekali_selama_belum_ditinjau(): void
    {
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($this->createUser('Penjual'));

        $this->actingAs($buyer)
            ->from(route('products.show', $product))
            ->post(route('products.report', $product), ['reason' => 'harga', 'note' => 'Terlalu mahal'])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('success');

        $this->actingAs($buyer)->post(route('products.report', $product), ['reason' => 'penipuan']);

        $this->assertDatabaseCount('product_reports', 1);
        $this->assertDatabaseHas('product_reports', ['reporter_id' => $buyer->user_id, 'reason' => 'harga', 'status' => 'baru']);

        $this->actingAs($buyer)->get(route('products.show', $product))
            ->assertSee('Sudah dilaporkan')
            ->assertDontSee('data-report-dialog', false);
    }

    public function test_validasi_alasan_dan_catatan_lainnya(): void
    {
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($this->createUser('Penjual'));

        $this->actingAs($buyer)->post(route('products.report', $product), ['reason' => 'ngawur'])->assertSessionHasErrors('reason');
        $this->actingAs($buyer)->post(route('products.report', $product), ['reason' => 'lainnya'])->assertSessionHasErrors('note');
        $this->assertDatabaseCount('product_reports', 0);
    }

    public function test_penjual_dan_tamu_tidak_bisa_melapor(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);

        $this->actingAs($seller)->post(route('products.report', $product), ['reason' => 'harga'])->assertForbidden();
        $this->actingAs($seller)->get(route('products.show', $product))->assertDontSee('data-report-open', false);
        auth()->logout();
        $this->post(route('products.report', $product), ['reason' => 'harga'])->assertRedirect(route('login'));
    }

    public function test_admin_melihat_dan_menyelesaikan_laporan(): void
    {
        $admin = $this->createUser('Admin', 'admin');
        $product = $this->createProduct($this->createUser('Penjual'), ['product_name' => 'Jam Mencurigakan']);
        foreach (['Rina', 'Budi'] as $name) {
            ProductReport::create(['product_id' => $product->product_id, 'reporter_id' => $this->createUser($name)->user_id, 'reason' => 'harga']);
        }

        $this->actingAs($admin)->get(route('admin.dashboard', ['bagian' => 'laporan']))
            ->assertOk()
            ->assertSee('Jam Mencurigakan')
            ->assertSee('2 laporan');

        $this->actingAs($admin)->patch(route('admin.reports.resolve', $product))
            ->assertRedirect(route('admin.dashboard', ['bagian' => 'laporan']));

        $this->assertSame(0, ProductReport::where('status', 'baru')->count());
    }

    public function test_non_admin_tidak_bisa_menyelesaikan_laporan(): void
    {
        $product = $this->createProduct($this->createUser('Penjual'));

        $this->actingAs($this->createUser('Biasa'))->patch(route('admin.reports.resolve', $product))->assertForbidden();
        $this->assertSame(0, ProductReport::count());
    }

    public function test_admin_hapus_barang_bertransaksi_menjadi_diarsipkan_dan_tersembunyi(): void
    {
        $admin = $this->createUser('Admin', 'admin');
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['product_name' => 'Barang Bermasalah']);
        $point = \App\Models\CampusMeetingPoint::create(['campus' => 'UNSIKA', 'point_name' => 'Perpus', 'address_description' => 'Lobi', 'is_active' => true]);
        $transaction = \App\Models\Transaction::create([
            'buyer_id' => $buyer->user_id, 'seller_id' => $seller->user_id, 'meeting_point_id' => $point->meeting_point_id,
            'subtotal_price' => 50000, 'service_fee' => 0, 'total_price' => 50000, 'payment_method' => 'cod', 'transaction_status' => 'selesai',
        ]);
        $transaction->items()->create(['product_id' => $product->product_id, 'quantity' => 1, 'agreed_price' => 50000, 'subtotal' => 50000]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect();

        $this->assertSame('diarsipkan', $product->fresh()->status);
        $this->get(route('home'))->assertDontSee('Barang Bermasalah');
        $this->actingAs($buyer)->get(route('products.show', $product))->assertNotFound();
        $this->actingAs($seller)->get(route('products.show', $product))->assertOk()->assertSee('Barang ini diarsipkan');
        $this->actingAs($seller)->get(route('products.edit', $product))->assertForbidden();
    }

    public function test_barang_yang_diarsipkan_admin_tidak_tayang_lagi_saat_pesanan_dibatalkan(): void
    {
        $admin = $this->createUser('Admin', 'admin');
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['stock' => 3]);
        $point = CampusMeetingPoint::create(['campus' => 'UNSIKA', 'point_name' => 'Perpus', 'address_description' => 'Lobi', 'is_active' => true]);
        $transaction = app(TransactionService::class)->createCodTransaction($buyer, $product, $point, 2);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product));
        $this->actingAs($seller)->post(route('transactions.cancel', $transaction), ['cancel_reason' => 'jadwal'])->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $transaction->fresh()->transaction_status);
        $this->assertSame('diarsipkan', $product->fresh()->status);
        $this->actingAs($buyer)->get(route('products.show', $product))->assertNotFound();
    }

    public function test_penjual_menghapus_barang_bertransaksi_tidak_menghapus_riwayat(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller);
        $point = CampusMeetingPoint::create(['campus' => 'UNSIKA', 'point_name' => 'Perpus', 'address_description' => 'Lobi', 'is_active' => true]);
        $transaction = app(TransactionService::class)->createCodTransaction($buyer, $product, $point);

        $this->actingAs($seller)->delete(route('products.destroy', $product))->assertRedirect(route('home'));

        $this->assertSame('diarsipkan', $product->fresh()->status);
        $this->assertSame(1, $transaction->items()->count());
        $this->actingAs($buyer)->get(route('transactions.show', $transaction))->assertOk()->assertSee('Barang Preloved');
    }

    public function test_penjual_menghapus_barang_tidak_menghapus_chat_dan_laporan(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $chatted = $this->createProduct($seller);
        $conversation = Conversation::create(['product_id' => $chatted->product_id, 'buyer_id' => $buyer->user_id, 'seller_id' => $seller->user_id]);
        $conversation->messages()->create(['sender_id' => $seller->user_id, 'message_text' => 'Transfer dulu ya']);
        $reported = $this->createProduct($seller);
        ProductReport::create(['product_id' => $reported->product_id, 'reporter_id' => $buyer->user_id, 'reason' => 'penipuan']);

        $this->actingAs($seller)->delete(route('products.destroy', $chatted));
        $this->actingAs($seller)->delete(route('products.destroy', $reported));

        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('product_reports', 1);
        $this->get(route('home'))->assertDontSee('Barang Preloved');
    }

    private function createUser(string $name, string $role = 'user'): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => uniqid('user-').'@seklov.test',
            'password' => bcrypt('password'),
            'campus' => 'UNSIKA',
            'cohort' => '2023',
            'is_verified' => true,
            'role' => $role,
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
            'condition' => 'Bekas',
            'stock' => 5,
            'status' => 'tersedia',
        ], $attributes));
    }
}
