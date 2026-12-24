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
            ->assertDontSee('Email')
            ->assertSee('Login untuk chat')
            ->assertSee(route('store.show', ['user' => $seller, 'tab' => 'reviews']), false);
    }

    public function test_pengunjung_yang_login_melihat_profil_toko_lengkap(): void
    {
        [$seller, $visitor] = array_map(fn (string $name) => User::forceCreate([
            'name' => $name,
            'email' => strtolower($name).'@example.test',
            'password' => bcrypt('password'),
            'campus' => 'UNSIKA',
            'is_verified' => true,
            'role' => 'user',
            'is_active' => true,
        ]), ['Penjual', 'Pengunjung']);

        $this->actingAs($visitor)->get(route('store.show', $seller))
            ->assertOk()
            ->assertSee('Chat Sekarang')
            ->assertSee('Universitas Singaperbangsa Karawang')
            ->assertSeeInOrder(['Tab profil', 'Barang dijual', 'Wishlist', 'Ulasan'])
            ->assertDontSee(route('store.show', ['user' => $seller, 'tab' => 'favorit']), false);

        foreach (['wishlist' => 'Permintaan Barang', 'reviews' => 'Belum ada ulasan'] as $tab => $text) {
            $this->get(route('store.show', ['user' => $seller, 'tab' => $tab]))->assertOk()->assertSee($text);
        }
    }

    public function test_halaman_bertab_punya_penanda_untuk_ganti_isi_di_tempat(): void
    {
        $user = User::forceCreate([
            'name' => 'Pengguna',
            'email' => 'pengguna@example.test',
            'password' => bcrypt('password'),
            'is_verified' => true,
            'role' => 'user',
            'is_active' => true,
        ]);

        // Dipakai resources/js/swap.js. Tanpa salah satunya, tab kembali memuat ulang halaman.
        foreach (['profile.me', 'transactions.index', 'notifications.index'] as $route) {
            $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'data-swap-content'), $route);
            $this->assertSame(2, substr_count($html, 'data-swap-region='), $route);
            $this->assertGreaterThan(1, substr_count($html, 'data-swap-link'), $route);
        }
    }

    public function test_wishlist_dan_ulasan_toko_perlu_login(): void
    {
        $seller = User::forceCreate([
            'name' => 'Penjual',
            'email' => 'penjual@example.test',
            'password' => bcrypt('password'),
            'is_verified' => true,
            'role' => 'user',
            'is_active' => true,
        ]);

        foreach (['wishlist', 'reviews'] as $tab) {
            $this->get(route('store.show', ['user' => $seller, 'tab' => $tab]))->assertRedirect(route('login'));
        }
    }

    public function test_rute_tentang_dan_faq_publik_tersedia(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Tentang Seklov');

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('FAQ Seklov')
            ->assertDontSee('TODO');
    }

    public function test_rute_privat_tetap_memerlukan_login(): void
    {
        $this->get(route('profile.me'))->assertRedirect(route('login'));
        $this->get(route('chat.index'))->assertRedirect(route('login'));
        $this->get(route('transactions.index'))->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }
}
