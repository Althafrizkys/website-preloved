<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Rating;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WishlistRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProfileReviewItemTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->seller, $this->buyer] = array_map(fn (string $name) => User::forceCreate([
            'name' => $name,
            'email' => strtolower($name).'@example.test',
            'password' => 'password',
            'is_verified' => true,
            'role' => 'user',
            'is_active' => true,
        ]), ['Penjual', 'Pembeli']);
    }

    public function test_ulasan_menampilkan_foto_dan_nama_barang_di_profil_sendiri_dan_toko(): void
    {
        $product = $this->createProduct('Jaket Kampus');
        $this->createReview(['product_id' => $product->product_id]);

        $pages = [
            [$this->seller, route('profile.me', ['tab' => 'reviews'])],
            [$this->buyer, route('store.show', ['user' => $this->seller, 'tab' => 'reviews'])],
        ];
        foreach ($pages as [$viewer, $url]) {
            $this->actingAs($viewer)->get($url)
                ->assertOk()
                ->assertSee('Jaket Kampus')
                ->assertSee('products/jaket-kampus-kecil.jpg')
                ->assertDontSee('products/video.mp4')
                ->assertSee('href="'.route('products.show', $product).'"', false);
        }
    }

    public function test_barang_yang_diarsipkan_hanya_disebut_namanya_untuk_orang_lain(): void
    {
        $product = $this->createProduct('Jaket Kampus');
        $this->createReview(['product_id' => $product->product_id]);
        $product->update(['status' => 'diarsipkan']);

        $this->actingAs($this->buyer)->get(route('store.show', ['user' => $this->seller, 'tab' => 'reviews']))
            ->assertOk()
            ->assertSee('Jaket Kampus')
            ->assertDontSee('products/jaket-kampus-kecil.jpg')
            ->assertDontSee(route('products.show', $product));
    }

    public function test_ulasan_dari_wishlist_memakai_nama_barang_yang_ditawarkan(): void
    {
        $wishlist = WishlistRequest::create([
            'user_id' => $this->buyer->user_id,
            'category_id' => Category::firstOrCreate(['category_name' => 'Fashion'])->category_id,
            'item_name' => 'Cari sepatu',
            'description' => 'Ukuran 42',
            'budget' => 100000,
            'image' => 'wishlists/sepatu.jpg',
            'expired_at' => now()->addWeek(),
            'status' => 'terpenuhi',
        ]);
        $this->createReview(['wishlist_request_id' => $wishlist->request_id, 'item_name_snapshot' => 'Sepatu Lari Biru']);

        $this->actingAs($this->seller)->get(route('profile.me', ['tab' => 'reviews']))
            ->assertOk()
            ->assertSee('Sepatu Lari Biru')
            ->assertSee('wishlists/sepatu.jpg');
    }

    public function test_jumlah_query_tidak_bertambah_mengikuti_jumlah_ulasan(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->buyer)->get(route('store.show', ['user' => $this->seller, 'tab' => 'reviews']))->assertOk();

            return count(DB::getQueryLog());
        };

        $this->createReview(['product_id' => $this->createProduct('Barang 0')->product_id]);
        $count();
        $one = $count();

        foreach (range(1, 4) as $i) {
            $this->createReview(['product_id' => $this->createProduct("Barang {$i}")->product_id]);
        }

        $this->assertSame($one, $count());
    }

    private function createProduct(string $name): Product
    {
        $product = Product::create([
            'seller_id' => $this->seller->user_id,
            'category_id' => Category::firstOrCreate(['category_name' => 'Fashion'])->category_id,
            'product_name' => $name,
            'description' => 'Barang kampus yang masih layak digunakan.',
            'price' => 100000,
            'condition' => 'Baik',
            'status' => 'terjual',
        ]);
        $slug = str($name)->slug();
        $product->media()->create(['media_type' => 'video', 'media_url' => 'products/video.mp4', 'file_size' => 1, 'display_order' => 0]);
        $product->media()->create([
            'media_type' => 'foto',
            'media_url' => "products/{$slug}.jpg",
            'thumbnail_url' => "products/{$slug}-kecil.jpg",
            'file_size' => 1,
            'display_order' => 1,
        ]);

        return $product;
    }

    private function createReview(array $item): void
    {
        $transaction = Transaction::create([
            'buyer_id' => $this->buyer->user_id,
            'seller_id' => $this->seller->user_id,
            'subtotal_price' => 100000,
            'total_price' => 100000,
            'payment_method' => 'cod',
            'transaction_status' => 'selesai',
        ]);
        $transaction->items()->create($item + ['quantity' => 1, 'agreed_price' => 100000, 'subtotal' => 100000]);

        Rating::create([
            'transaction_id' => $transaction->transaction_id,
            'reviewer_id' => $this->buyer->user_id,
            'reviewed_user_id' => $this->seller->user_id,
            'stars' => 5,
            'review' => 'Barang bagus.',
        ]);
    }
}
