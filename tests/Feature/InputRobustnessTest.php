<?php

namespace Tests\Feature;

use App\Models\CampusMeetingPoint;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InputRobustnessTest extends TestCase
{
    use RefreshDatabase;

    public function test_parameter_berbentuk_array_tidak_membuat_halaman_error(): void
    {
        $this->get('/?q[]=x')->assertOk();
        $this->post('/lupa-password', ['email' => ['x']])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => ['x'], 'password' => ['x']])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => ['x'], 'password' => ['x']])->assertSessionHasErrors('email');

        $this->actingAs($this->createUser('Mahasiswa'));
        foreach (['/wishlist?q[]=x', '/chat?q[]=x', '/profil-saya?tab[]=x', '/transaksi?tab[]=x', '/notifikasi?page[]=x'] as $url) {
            $this->assertLessThan(500, $this->get($url)->getStatusCode(), $url);
        }

        $this->actingAs($this->createAdmin())
            ->get('/admin?bagian[]=x&q[]=x&role[]=x&campus[]=x&point_q[]=x&product_q[]=x&product_status[]=x&tx_q[]=x&tx_status[]=x')
            ->assertOk();
    }

    public function test_pencarian_admin_menemukan_nama(): void
    {
        $seller = $this->createUser('Rahmat Hidayat');
        $this->createProduct($seller, 'Kalkulator Casio');
        CampusMeetingPoint::create(['campus' => 'UNSIKA', 'point_name' => 'Perpustakaan Pusat', 'address_description' => 'Lobi', 'is_active' => true]);
        $this->actingAs($this->createAdmin());

        $this->assertSame(['Rahmat Hidayat'], $this->get('/admin?bagian=pengguna&q=hidayat')->viewData('users')->pluck('name')->all());
        $this->assertSame(['Kalkulator Casio'], $this->get('/admin?bagian=produk&product_q=casio')->viewData('products')->pluck('product_name')->all());
        $this->assertSame(['Kalkulator Casio'], $this->get('/admin?bagian=produk&product_q=rahmat')->viewData('products')->pluck('product_name')->all());
        $this->assertSame(['Perpustakaan Pusat'], $this->get('/admin?bagian=titik-cod&point_q=perpustakaan')->viewData('meetingPoints')->pluck('point_name')->all());
    }

    public function test_pesan_yang_masuk_saat_chat_terbuka_tercatat_dibaca(): void
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $conversation = Conversation::create([
            'product_id' => $this->createProduct($seller, 'Jaket')->product_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
        ]);
        $incoming = $conversation->messages()->create(['sender_id' => $seller->user_id, 'message_text' => 'Masih ada']);
        $own = $conversation->messages()->create(['sender_id' => $buyer->user_id, 'message_text' => 'Oke']);

        $this->actingAs($buyer)->getJson(route('chat.messages', $conversation))->assertOk()->assertJsonCount(2, 'messages');

        $this->assertNotNull(Message::find($incoming->message_id)->read_at);
        $this->assertNull(Message::find($own->message_id)->read_at);
    }

    private function createAdmin(): User
    {
        $admin = $this->createUser('Admin Seklov');
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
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

    private function createProduct(User $seller, string $name): Product
    {
        return Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => Category::firstOrCreate(['category_name' => 'Fashion'])->category_id,
            'product_name' => $name,
            'description' => 'Barang kampus yang masih layak digunakan.',
            'price' => 100000,
            'condition' => 'Baik',
            'stock' => 2,
            'status' => 'tersedia',
        ]);
    }
}
