<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use App\Models\WishlistRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RupiahInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_budget_wishlist_dengan_titik_tersimpan_utuh(): void
    {
        $user = $this->createUser('Pencari');

        $this->actingAs($user)->post(route('wishlist.store'), $this->wishlistData('1.000.000') + ['durasi' => 30])
            ->assertSessionHasNoErrors();
        $wishlist = WishlistRequest::sole();
        $this->assertSame(1000000, (int) $wishlist->budget);

        $this->get(route('wishlist.edit', $wishlist))->assertOk()->assertSee('value="1.000.000"', false);

        $this->put(route('wishlist.update', $wishlist), $this->wishlistData('250.000'))->assertSessionHasNoErrors();
        $this->assertSame(250000, (int) $wishlist->fresh()->budget);
    }

    public function test_budget_yang_tidak_jelas_ditolak(): void
    {
        $this->actingAs($this->createUser('Pencari'))
            ->post(route('wishlist.store'), $this->wishlistData('12.5') + ['durasi' => 30])
            ->assertSessionHasErrors('budget');
        $this->assertDatabaseCount('wishlist_requests', 0);
    }

    public function test_harga_tawaran_wishlist_dengan_titik_tersimpan_utuh(): void
    {
        $owner = $this->createUser('Pemilik');
        $seller = $this->createUser('Penjual');
        $wishlist = $owner->wishlistRequests()->create([
            ...$this->wishlistData(60000),
            'status' => 'aktif',
            'expired_at' => now()->addWeek(),
        ]);
        $conversation = Conversation::create([
            'wishlist_request_id' => $wishlist->request_id,
            'buyer_id' => $owner->user_id,
            'seller_id' => $seller->user_id,
        ]);

        $this->actingAs($seller)
            ->post(route('wishlist-deals.store', $conversation), ['offered_price' => '50.000'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('negotiations', ['offered_price' => 50000]);
    }

    public function test_filter_harga_beranda_membaca_titik(): void
    {
        $seller = $this->createUser('Penjual');
        foreach (['Barang Murah' => 50000, 'Barang Mahal' => 500000] as $name => $price) {
            Product::create([
                'seller_id' => $seller->user_id,
                'category_id' => $this->categoryId(),
                'product_name' => $name,
                'price' => $price,
                'description' => 'Barang untuk pengujian filter.',
                'condition' => config('seklov.products.conditions')[0],
                'stock' => 1,
                'is_negotiable' => true,
                'status' => 'tersedia',
            ]);
        }

        $this->get('/?harga_min=100.000&harga_max=1.000.000')
            ->assertOk()
            ->assertSee('Barang Mahal')
            ->assertDontSee('Barang Murah')
            ->assertSee('value="100.000"', false)
            ->assertSee('value="1.000.000"', false);
    }

    public function test_tombol_dan_judul_memakai_buat_wishlist(): void
    {
        $this->actingAs($this->createUser('Pencari'));

        foreach ([route('wishlist.index'), route('wishlist.create'), route('profile.me', ['tab' => 'wishlist'])] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Buat Wishlist')
                ->assertDontSee('Minta Barang')
                ->assertDontSee('Tambah Wishlist');
        }
    }

    private function wishlistData(int|string $budget): array
    {
        return [
            'item_name' => 'Kalkulator',
            'category_id' => $this->categoryId(),
            'condition' => config('seklov.products.conditions')[0],
            'budget' => $budget,
        ];
    }

    private function categoryId(): int
    {
        return Category::firstOrCreate(['category_name' => 'Fashion'])->category_id;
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
}
