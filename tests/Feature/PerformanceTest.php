<?php

namespace Tests\Feature;

use App\Models\CampusMeetingPoint;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_memuat_50_pesan_terakhir_dan_sisanya_saat_diminta(): void
    {
        [$conversation, $buyer] = $this->createConversation();
        foreach (range(1, 120) as $i) {
            $conversation->messages()->create(['sender_id' => $buyer->user_id, 'message_text' => 'Pesan-'.$i.'.', 'sent_at' => now()->addSeconds($i)]);
        }
        $this->actingAs($buyer);

        $this->get(route('chat.show', $conversation))
            ->assertSee('Pesan-120.')->assertSee('Pesan-71.')->assertDontSee('Pesan-70.')
            ->assertSee('Muat pesan sebelumnya');
        $this->get(route('chat.show', ['conversation' => $conversation, 'pesan' => 150]))
            ->assertSee('Pesan-1.')
            ->assertDontSee('Muat pesan sebelumnya');
    }

    public function test_tawaran_yang_menunggu_tetap_tampil_walau_pesannya_banyak(): void
    {
        [$conversation, $buyer, $seller] = $this->createConversation();
        $conversation->negotiations()->create(['sender_id' => $buyer->user_id, 'offered_price' => 81000, 'quantity' => 1, 'status' => 'ditolak'])->forceFill(['created_at' => now()->subHours(2)])->save();
        $conversation->negotiations()->create(['sender_id' => $buyer->user_id, 'offered_price' => 92000, 'quantity' => 1, 'status' => 'menunggu'])->forceFill(['created_at' => now()->subHour()])->save();
        foreach (range(1, 60) as $i) {
            $conversation->messages()->create(['sender_id' => $buyer->user_id, 'message_text' => 'Halo', 'sent_at' => now()->addSeconds($i)]);
        }

        $this->actingAs($seller)->get(route('chat.show', $conversation))->assertSee('Rp92.000')->assertDontSee('Rp81.000');
        $this->get(route('chat.show', ['conversation' => $conversation, 'pesan' => 100]))->assertSee('Rp92.000')->assertSee('Rp81.000');
    }

    public function test_kategori_dan_titik_cod_dari_cache_dan_ikut_berubah(): void
    {
        Category::create(['category_name' => 'Buku']);
        $point = CampusMeetingPoint::create(['campus' => 'UNSIKA', 'point_name' => 'Perpustakaan', 'address_description' => 'Lobi', 'is_active' => true]);
        $this->assertSame(['Buku'], Category::options()->pluck('category_name')->all());
        $this->assertSame(['Perpustakaan'], CampusMeetingPoint::activeOptions()->pluck('point_name')->all());

        DB::enableQueryLog();
        Category::options();
        CampusMeetingPoint::activeOptions();
        $this->assertSame([], DB::getQueryLog());

        Category::create(['category_name' => 'Alat Tulis']);
        $point->update(['is_active' => false]);
        $this->assertSame(['Alat Tulis', 'Buku'], Category::options()->pluck('category_name')->all());
        $this->assertCount(0, CampusMeetingPoint::activeOptions());
    }

    public function test_dashboard_admin_hanya_memuat_bagian_yang_dibuka(): void
    {
        $admin = $this->createUser('Admin');
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);

        DB::enableQueryLog();
        $this->get(route('admin.dashboard', ['bagian' => 'titik-cod']))->assertOk();
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");

        $this->assertStringNotContainsString('from "users" order by', $queries);
        $this->assertStringNotContainsString('from "products" order by', $queries);
        $this->assertStringNotContainsString('from "transactions" order by', $queries);
        $this->assertStringNotContainsString('from "product_reports" where "status" = ? order by', $queries);
    }

    /** @return array{0: Conversation, 1: User, 2: User} */
    private function createConversation(): array
    {
        $seller = $this->createUser('Penjual');
        $buyer = $this->createUser('Pembeli');
        $product = Product::create([
            'seller_id' => $seller->user_id,
            'category_id' => Category::create(['category_name' => 'Fashion'])->category_id,
            'product_name' => 'Jaket Kampus',
            'description' => 'Barang kampus yang masih layak digunakan.',
            'price' => 100000,
            'condition' => 'Baik',
            'stock' => 2,
            'status' => 'tersedia',
        ]);

        return [Conversation::create([
            'product_id' => $product->product_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
        ]), $buyer, $seller];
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
}
