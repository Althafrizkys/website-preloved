<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_toko_dapat_dibuka_tamu_dan_hanya_memuat_produk_tersedia(): void
    {
        $seller = User::forceCreate([
            'name' => 'Toko Publik',
            'email' => 'privat@example.test',
            'password' => bcrypt('password'),
            'campus' => 'UNSIKA',
            'cohort' => '2023',
            'is_verified' => true,
            'role' => 'user',
            'is_active' => true,
        ]);
        $category = Category::create(['category_name' => 'Fashion']);

        Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => $category->category_id,
            'product_name' => 'Jaket Tersedia',
            'description' => 'Masih layak dipakai.',
            'price' => 100000,
            'condition' => 'Bekas',
            'stock' => 1,
            'status' => 'tersedia',
        ]);
        Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => $category->category_id,
            'product_name' => 'Jaket Terjual',
            'description' => 'Sudah terjual.',
            'price' => 80000,
            'condition' => 'Bekas',
            'stock' => 0,
            'status' => 'terjual',
        ]);

        $this->get(route('store.show', $seller))
            ->assertOk()
            ->assertSee('Toko Publik')
            ->assertSee('Jaket Tersedia')
            ->assertDontSee('Jaket Terjual')
            ->assertDontSee('privat@example.test')
            ->assertDontSee('Email');
    }

    public function test_rute_tentang_dan_faq_publik_tersedia(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Tentang Seklov');

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('FAQ Seklov');
    }

    public function test_rute_privat_tetap_memerlukan_login(): void
    {
        $this->get(route('profile.me'))->assertRedirect(route('login'));
        $this->get(route('chat.index'))->assertRedirect(route('login'));
        $this->get(route('transactions.index'))->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
    }
}
