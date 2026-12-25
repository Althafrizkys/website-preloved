<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Models\WishlistRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WishlistDurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_wishlist_selamanya_tetap_tampil_dan_bisa_ditawar_setelah_bertahun_tahun(): void
    {
        $owner = $this->createUser('Pemilik');
        $seller = $this->createUser('Penjual');

        $this->actingAs($owner)->get(route('wishlist.create'))->assertOk()->assertSee('Selamanya');
        $this->postWishlist($owner, 'selamanya')->assertSessionHasNoErrors();
        $wishlist = WishlistRequest::sole();
        $this->assertNull($wishlist->expired_at);

        $this->travel(5)->years();

        $this->get(route('profile.me', ['tab' => 'wishlist']))->assertOk()
            ->assertSee('Berlaku selamanya')
            ->assertDontSee('Kedaluwarsa');

        $this->actingAs($seller);
        foreach ([route('wishlist.index'), route('store.show', ['user' => $owner, 'tab' => 'wishlist'])] as $url) {
            $this->get($url)->assertOk()->assertSee('Kalkulator')->assertSee('Berlaku selamanya');
        }

        $this->post(route('chat.wishlist.start', $wishlist))->assertRedirect();
        $conversation = $wishlist->conversations()->sole();
        $this->get(route('chat.show', $conversation))->assertOk()->assertSee('Kirim penawaran');
        $this->post(route('wishlist-deals.store', $conversation), ['offered_price' => '50.000'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('negotiations', ['offered_price' => 50000]);
    }

    public function test_durasi_hari_tetap_kedaluwarsa(): void
    {
        $owner = $this->createUser('Pemilik');
        $this->postWishlist($owner, '7')->assertSessionHasNoErrors();
        $wishlist = WishlistRequest::sole();
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, $wishlist->expired_at->timestamp, 5);

        $this->travel(8)->days();

        $this->actingAs($this->createUser('Penjual'));
        $this->get(route('wishlist.index'))->assertOk()->assertDontSee('Kalkulator');
        $this->post(route('chat.wishlist.start', $wishlist))->assertNotFound();
    }

    public function test_durasi_lain_ditolak(): void
    {
        $this->postWishlist($this->createUser('Pemilik'), '365')->assertSessionHasErrors('durasi');
        $this->assertDatabaseCount('wishlist_requests', 0);
    }

    private function postWishlist(User $user, string $durasi): TestResponse
    {
        return $this->actingAs($user)->post(route('wishlist.store'), [
            'item_name' => 'Kalkulator',
            'category_id' => Category::firstOrCreate(['category_name' => 'Fashion'])->category_id,
            'condition' => config('seklov.products.conditions')[0],
            'budget' => '60.000',
            'durasi' => $durasi,
        ]);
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
