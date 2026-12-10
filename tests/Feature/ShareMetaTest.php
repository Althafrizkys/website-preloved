<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShareMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_barang_punya_meta_pratinjau_link(): void
    {
        $seller = User::forceCreate(['name' => 'Penjual', 'email' => 'p@seklov.test', 'password' => bcrypt('x'), 'campus' => 'UNSIKA', 'cohort' => '2023', 'is_verified' => true, 'role' => 'user']);
        $product = Product::create([
            'seller_id' => $seller->user_id, 'category_id' => Category::create(['category_name' => 'Fashion'])->category_id,
            'product_name' => 'Jaket Denim', 'description' => 'Jaket denim masih bagus.', 'price' => 150000,
            'condition' => 'Bekas', 'stock' => 1, 'status' => 'tersedia',
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Jaket Denim — Rp150.000">', false)
            ->assertSee('property="og:image" content="http', false)
            ->assertSee('<meta property="og:type" content="product">', false);
    }

    public function test_beranda_memakai_gambar_bagikan_default(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('images/og-seklov.jpg', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false);
    }
}
