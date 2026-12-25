<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnavailableProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_diarsipkan_menampilkan_penjelasan_tanpa_membuka_detailnya(): void
    {
        $seller = $this->createUser('Penjual');
        $archived = $this->createProduct($seller, ['product_name' => 'Sweater Rahasia', 'description' => 'Deskripsi rahasia', 'status' => 'diarsipkan', 'stock' => 0]);
        $this->createProduct($seller, ['product_name' => 'Kalkulator', 'category_id' => $this->category('Elektronik')]);
        $this->createProduct($seller, ['product_name' => 'Jaket Serupa', 'created_at' => now()->subDay()]);
        $this->createProduct($seller, ['product_name' => 'Kaos Terjual', 'status' => 'terjual', 'stock' => 0]);

        $this->get(route('products.show', $archived))
            ->assertNotFound()
            ->assertSee('Barang ini sudah tidak dijual')
            ->assertSee('noindex')
            ->assertSeeInOrder(['Jaket Serupa', 'Kalkulator'])
            ->assertDontSee('Kaos Terjual')
            ->assertDontSee('Sweater Rahasia')
            ->assertDontSee('Deskripsi rahasia')
            ->assertDontSee('Halaman tidak ditemukan');
    }

    public function test_barang_yang_tidak_pernah_ada_tetap_404_biasa(): void
    {
        $this->get('/barang/999')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_barang_terjual_tetap_terbuka_dengan_keterangan(): void
    {
        $seller = $this->createUser('Penjual');
        $sold = $this->createProduct($seller, ['status' => 'terjual', 'stock' => 0]);

        $this->get(route('products.show', $sold))->assertOk()
            ->assertSee('Barang ini sudah terjual.')
            ->assertSee('Cari barang lain');

        $available = $this->createProduct($seller, ['product_name' => 'Jaket Serupa']);

        $this->get(route('products.show', $sold))->assertOk()->assertSee('Lihat barang serupa');
        $this->get(route('products.show', $available))->assertOk()->assertDontSee('Barang ini sudah terjual.');
    }

    public function test_keranjang_membedakan_barang_yang_dihapus_dan_yang_terjual(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, ['status' => 'diarsipkan', 'stock' => 0]);
        $item = CartItem::create(['user_id' => $buyer->user_id, 'product_id' => $product->product_id, 'quantity' => 1]);
        $this->actingAs($buyer);

        $this->get(route('cart.index'))->assertSee('Sudah tidak dijual')->assertDontSee('Stok habis / sudah terjual');

        $product->update(['status' => 'terjual']);
        $this->get(route('cart.index'))->assertSee('Stok habis / sudah terjual')->assertDontSee('Sudah tidak dijual');

        $this->delete(route('cart.destroy', $item))->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('cart_items', 0);
    }

    private function category(string $name): int
    {
        return Category::firstOrCreate(['category_name' => $name])->category_id;
    }

    private function createUser(string $name): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => uniqid('user-').'@seklov.test',
            'password' => 'password',
            'campus' => 'UNSIKA',
            'cohort' => '2023',
            'is_verified' => true,
            'role' => 'user',
        ]);
    }

    private function createProduct(User $seller, array $attributes = []): Product
    {
        return Product::forceCreate(array_merge([
            'seller_id' => $seller->user_id,
            'category_id' => $this->category('Fashion'),
            'product_name' => 'Jaket Kampus',
            'description' => 'Barang kampus yang masih layak digunakan.',
            'price' => 100000,
            'condition' => 'Baik',
            'stock' => 1,
            'is_negotiable' => true,
            'status' => 'tersedia',
        ], $attributes));
    }
}
