<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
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

    public function test_halaman_publik_diindeks_dan_halaman_login_ditutup(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index, follow">', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_halaman_produk_memuat_json_ld(): void
    {
        $seller = User::forceCreate([
            'name' => 'Penjual JSON',
            'email' => 'json@example.test',
            'password' => bcrypt('x'),
            'campus' => 'UNSIKA',
            'cohort' => '2023',
            'is_verified' => true,
            'role' => 'user',
            'is_active' => true,
        ]);
        $product = Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => Category::create(['category_name' => 'Fashion'])->category_id,
            'product_name' => 'Jaket JSON',
            'description' => 'Jaket yang masih layak dipakai.',
            'price' => 125000,
            'condition' => 'Bekas',
            'stock' => 1,
            'status' => 'tersedia',
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"availability":"https://schema.org/InStock"', false);
    }

    public function test_sitemap_memuat_produk_tersedia_dan_tidak_memuat_produk_terjual(): void
    {
        $seller = User::forceCreate([
            'name' => 'Penjual Sitemap',
            'email' => 'sitemap@example.test',
            'password' => bcrypt('x'),
            'campus' => 'UBP',
            'cohort' => '2023',
            'is_verified' => true,
            'role' => 'user',
            'is_active' => true,
        ]);
        $category = Category::create(['category_name' => 'Buku']);

        $available = Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => $category->category_id,
            'product_name' => 'Buku Tersedia',
            'description' => 'Masih bagus.',
            'price' => 50000,
            'condition' => 'Bekas',
            'stock' => 1,
            'status' => 'tersedia',
        ]);
        $sold = Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => $category->category_id,
            'product_name' => 'Buku Terjual',
            'description' => 'Sudah terjual.',
            'price' => 40000,
            'condition' => 'Bekas',
            'stock' => 0,
            'status' => 'terjual',
        ]);

        Cache::forget('sitemap.xml');

        $response = $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $response->assertSee(route('products.show', $available), false);
        $response->assertDontSee(route('products.show', $sold), false);
        $response->assertSee(route('store.show', $seller), false);
        $response->assertSee(route('about'), false);
        $response->assertSee(route('faq'), false);
    }
}
