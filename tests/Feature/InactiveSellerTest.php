<?php

namespace Tests\Feature;

use App\Models\CampusMeetingPoint;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Negotiation;
use App\Models\Product;
use App\Models\User;
use App\Models\WishlistRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactiveSellerTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_penjual_nonaktif_hilang_dari_katalog_dan_daftar_lain(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller, 'Jaket Nonaktif');
        $activeProduct = $this->createProduct($this->createUser('Penjual Aktif'), 'Buku Aktif');
        $buyer->favoriteProducts()->attach($product->product_id);

        $this->actingAs($buyer)->get(route('home'))->assertSee('Jaket Nonaktif');
        $this->deactivate($seller);

        $this->get(route('home'))->assertSee('Buku Aktif')->assertDontSee('Jaket Nonaktif');
        $this->get(route('products.show', $activeProduct))->assertOk()->assertDontSee('Jaket Nonaktif');
        $this->get(route('profile.me', ['tab' => 'favorit']))->assertOk()->assertDontSee('Jaket Nonaktif');
    }

    public function test_halaman_barang_dan_toko_penjual_nonaktif_hanya_terbuka_untuk_admin(): void
    {
        $seller = $this->createUser('Penjual');
        $product = $this->createProduct($seller);
        $this->deactivate($seller);

        $this->get(route('products.show', $product))->assertNotFound();
        $this->actingAs($this->createUser('Pembeli'))->get(route('products.show', $product))->assertNotFound();
        $this->get(route('store.show', $seller))->assertNotFound();

        $admin = $this->createUser('Admin');
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get(route('products.show', $product))->assertOk();
        $this->get(route('store.show', $seller))->assertOk();
    }

    public function test_barang_penjual_nonaktif_tidak_bisa_dibeli_ditawar_atau_ditanyakan(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = $this->createProduct($seller);
        $cartItem = CartItem::create(['user_id' => $buyer->user_id, 'product_id' => $product->product_id, 'quantity' => 1]);
        $otherProduct = $this->createProduct($seller);
        $meetingPoint = $this->createMeetingPoint();
        $this->deactivate($seller);
        $this->actingAs($buyer);

        $this->get(route('transactions.create', $product))->assertNotFound();
        $this->post(route('transactions.store'), [
            'product_id' => $product->product_id,
            'meeting_point_id' => $meetingPoint->meeting_point_id,
            'quantity' => 1,
        ])->assertSessionHasErrors('product_id');

        $this->post(route('cart.store'), ['product_id' => $otherProduct->product_id])->assertSessionHasErrors('product_id');
        $this->get(route('cart.index'))->assertOk()->assertSee('Penjual tidak aktif');
        $this->post(route('cart.place-order'), [
            'items' => [$cartItem->cart_item_id],
            'meeting_point_id' => $meetingPoint->meeting_point_id,
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('transactions', 0);

        $this->post(route('negotiations.store', $product), ['offered_price' => 90000])->assertForbidden();
        $this->assertDatabaseCount('negotiations', 0);

        $this->post(route('chat.start', $product))->assertForbidden();
        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_wishlist_akun_nonaktif_tidak_tampil_dan_tidak_bisa_dihubungi(): void
    {
        $owner = $this->createUser('Pemilik');
        $wishlist = $this->createWishlist($owner);
        $this->actingAs($this->createUser('Penjual'));
        $this->get(route('wishlist.index'))->assertSee('Kalkulator Dicari');

        $this->deactivate($owner);

        $this->get(route('wishlist.index'))->assertOk()->assertDontSee('Kalkulator Dicari');
        $this->post(route('chat.wishlist.start', $wishlist))->assertNotFound();
    }

    public function test_kesepakatan_wishlist_dengan_penjual_nonaktif_tidak_bisa_dibayar(): void
    {
        $owner = $this->createUser('Pemilik');
        $seller = $this->createUser('Penjual');
        $wishlist = $this->createWishlist($owner);
        $conversation = Conversation::create([
            'wishlist_request_id' => $wishlist->request_id,
            'buyer_id' => $owner->user_id,
            'seller_id' => $seller->user_id,
        ]);
        $offer = Negotiation::create([
            'conversation_id' => $conversation->conversation_id,
            'offered_item_name' => $wishlist->item_name,
            'sender_id' => $seller->user_id,
            'offered_price' => 50000,
            'quantity' => 1,
            'status' => 'diterima',
        ]);
        $this->deactivate($seller);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'negotiation_id' => $offer->negotiation_id,
            'meeting_point_id' => $this->createMeetingPoint()->meeting_point_id,
            'quantity' => 1,
        ])->assertSessionHasErrors('negotiation_id');
        $this->assertDatabaseCount('transactions', 0);
    }

    private function deactivate(User $user): void
    {
        $user->forceFill(['is_active' => false])->save();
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

    private function createWishlist(User $owner): WishlistRequest
    {
        return WishlistRequest::create([
            'user_id' => $owner->user_id,
            'category_id' => Category::firstOrCreate(['category_name' => 'Fashion'])->category_id,
            'item_name' => 'Kalkulator Dicari',
            'condition' => 'Baik',
            'budget' => 60000,
            'status' => 'aktif',
            'expired_at' => now()->addWeek(),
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
}
