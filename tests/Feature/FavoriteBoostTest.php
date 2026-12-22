<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBoost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteBoostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['seklov.boost.enabled' => true]);
    }

    public function test_user_bisa_menyimpan_dan_menghapus_favorit(): void
    {
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($this->createUser('Penjual'));

        $this->actingAs($buyer)
            ->postJson(route('products.favorite', $product))
            ->assertOk()
            ->assertJson(['favorited' => true, 'count' => 1]);
        $this->assertDatabaseHas('product_favorites', ['user_id' => $buyer->user_id, 'product_id' => $product->product_id]);

        $this->actingAs($buyer)
            ->postJson(route('products.favorite', $product))
            ->assertJson(['favorited' => false, 'count' => 0]);
        $this->assertDatabaseMissing('product_favorites', ['user_id' => $buyer->user_id]);
    }

    public function test_penjual_dapat_notifikasi_favorit_tanpa_nama_penyuka_dan_digabung(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller, ['product_name' => 'Jaket Kampus']);
        $first = $this->createUser('Rahasia Satu');
        $second = $this->createUser('Rahasia Dua');

        $this->actingAs($first)->postJson(route('products.favorite', $product));
        $this->actingAs($second)->postJson(route('products.favorite', $product));

        $notifications = \App\Models\UserNotification::where('user_id', $seller->user_id)->where('notification_type', 'favorit')->get();
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString('2 orang', $notifications->first()->message);
        $this->assertStringNotContainsString('Rahasia', $notifications->first()->message);

        // Batal favorit tidak membuat notifikasi baru; pemilik menyimpan barang sendiri juga tidak.
        $this->actingAs($first)->postJson(route('products.favorite', $product));
        $this->actingAs($seller)->postJson(route('products.favorite', $product));
        $this->assertSame(1, \App\Models\UserNotification::where('notification_type', 'favorit')->count());

        $this->actingAs($seller)->get(route('notifications.index'))->assertOk()->assertSee('Barangmu difavoritkan')->assertSee('Lihat barang');
    }

    public function test_tamu_harus_login_untuk_favorit(): void
    {
        $product = $this->createProduct($this->createUser('Penjual'));

        $this->post(route('products.favorite', $product))->assertRedirect(route('login'));
    }

    public function test_tab_favorit_hanya_di_profil_sendiri(): void
    {
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($this->createUser('Penjual'), ['product_name' => 'Jaket Favoritku']);
        $buyer->favoriteProducts()->attach($product->product_id);

        $this->actingAs($buyer)
            ->get(route('profile.me', ['tab' => 'favorit']))
            ->assertOk()
            ->assertSee('Jaket Favoritku');

        // Orang lain tidak melihat tab favorit; tab kembali ke barang dijual.
        $this->actingAs($this->createUser('Tamu'))
            ->get(route('store.show', ['user' => $buyer, 'tab' => 'favorit']))
            ->assertOk()
            ->assertDontSee('Jaket Favoritku');
    }

    public function test_pemilik_bisa_boost_dan_barang_tampil_paling_atas(): void
    {
        $seller = $this->createUser('Penjual');
        $old = $this->createProduct($seller, ['product_name' => 'Barang Lama Diboost']);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();
        $this->createProduct($seller, ['product_name' => 'Barang Baru Biasa']);

        $this->actingAs($seller)
            ->post(route('products.boost.store', $old), ['days' => 5])
            ->assertRedirect(route('products.show', $old));

        $boost = ProductBoost::firstOrFail();
        $this->assertSame(4000, $boost->price);
        $this->assertSame('simulasi', $boost->payment_method);
        $this->assertTrue($boost->ends_at->between(now()->addDays(5)->subMinute(), now()->addDays(5)->addMinute()));

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Barang Lama Diboost', 'Barang Baru Biasa']);
    }

    public function test_boost_baru_menyambung_boost_yang_masih_aktif(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);

        $this->actingAs($seller)->post(route('products.boost.store', $product), ['days' => 3]);
        $this->actingAs($seller)->post(route('products.boost.store', $product), ['days' => 7]);

        $this->assertTrue($product->fresh()->activeBoost->ends_at->between(now()->addDays(10)->subMinute(), now()->addDays(10)->addMinute()));
    }

    public function test_total_masa_boost_paling_lama_14_hari(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);
        $this->actingAs($seller);

        $this->post(route('products.boost.store', $product), ['days' => 7])->assertSessionHasNoErrors();
        $this->post(route('products.boost.store', $product), ['days' => 7])->assertSessionHasNoErrors();
        $this->post(route('products.boost.store', $product), ['days' => 3])->assertSessionHasErrors('days');
        $this->assertDatabaseCount('product_boosts', 2);

        $this->travel(4)->days();
        $this->post(route('products.boost.store', $product), ['days' => 3])->assertSessionHasNoErrors();
    }

    public function test_barang_yang_diarsipkan_tidak_bisa_difavoritkan_tapi_bisa_dilepas(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller);
        $this->actingAs($buyer)->postJson(route('products.favorite', $product))->assertOk();
        $product->update(['status' => 'diarsipkan']);

        $this->postJson(route('products.favorite', $product))->assertOk()->assertJson(['favorited' => false]);
        $this->postJson(route('products.favorite', $product))->assertForbidden();
        $this->assertDatabaseCount('product_favorites', 0);
    }

    public function test_boost_yang_dimatikan_tidak_tampil_dan_tidak_bisa_dibeli(): void
    {
        config(['seklov.boost.enabled' => false]);
        $seller = $this->createUser('Penjual');
        $old = $this->createProduct($seller, ['product_name' => 'Pernah Diboost']);
        $old->forceFill(['created_at' => now()->subDay()])->save();
        $this->createProduct($seller, ['product_name' => 'Barang Baru Biasa']);
        ProductBoost::create([
            'product_id' => $old->product_id,
            'user_id' => $seller->user_id,
            'days' => 7,
            'price' => 5000,
            'payment_method' => 'simulasi',
            'starts_at' => now(),
            'ends_at' => now()->addDays(7),
        ]);

        $this->get(route('home'))->assertOk()->assertSeeInOrder(['Barang Baru Biasa', 'Pernah Diboost'])->assertDontSee('Boost');
        $this->actingAs($this->createUser('Pembeli'))->postJson(route('products.favorite', $old));

        $this->actingAs($seller);
        foreach ([route('products.show', ['product' => $old, 'boost' => 'open']), route('products.edit', $old), route('notifications.index'), route('profile.me')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('data-boost', false)->assertDontSee('Boost barang');
        }
        $this->get(route('help.show', 'cara-jual-beli'))->assertDontSee('Boost');
        $this->get(route('help.show', 'syarat-ketentuan'))->assertDontSee('Boost')->assertSee('Perilaku pengguna');

        $this->get(route('products.boost', $old))->assertNotFound();
        $this->post(route('products.boost.store', $old), ['days' => 3])->assertNotFound();
        $this->assertDatabaseCount('product_boosts', 1);
        $this->assertStringNotContainsString('Pertimbangkan boost', \App\Models\UserNotification::firstOrFail()->message);
    }

    public function test_boost_hanya_untuk_pemilik_dan_paket_yang_ada(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);

        $this->actingAs($this->createUser('Orang lain'))
            ->post(route('products.boost.store', $product), ['days' => 3])
            ->assertForbidden();

        $this->actingAs($seller)
            ->post(route('products.boost.store', $product), ['days' => 10])
            ->assertSessionHasErrors('days');

        $this->assertDatabaseCount('product_boosts', 0);
    }

    public function test_boost_kedaluwarsa_tidak_lagi_di_atas(): void
    {
        $seller = $this->createUser('Penjual');
        $old = $this->createProduct($seller, ['product_name' => 'Boost Sudah Habis']);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();
        $this->createProduct($seller, ['product_name' => 'Barang Terbaru']);
        ProductBoost::create([
            'product_id' => $old->product_id,
            'user_id' => $seller->user_id,
            'days' => 3,
            'price' => 2000,
            'starts_at' => now()->subDays(4),
            'ends_at' => now()->subDay(),
        ]);

        $this->get(route('home'))->assertSeeInOrder(['Barang Terbaru', 'Boost Sudah Habis']);
    }

    public function test_modal_boost_hanya_tampil_untuk_pemilik(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);

        $this->actingAs($seller)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('data-boost-dialog', false)
            ->assertSee('Paling laku');

        $this->actingAs($this->createUser('Pembeli'))
            ->get(route('products.show', $product))
            ->assertDontSee('data-boost-dialog', false);

        $this->actingAs($seller)
            ->get(route('products.boost', $product))
            ->assertRedirect(route('products.show', ['product' => $product, 'boost' => 'open']));
    }

    private function createUser(string $name): User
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
