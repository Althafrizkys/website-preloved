<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_blokir_menghentikan_pesan_dua_arah_dan_bisa_dibuka(): void
    {
        [$buyer, $seller, $conversation] = $this->conversation();

        $this->actingAs($buyer)->from(route('chat.show', $conversation))
            ->post(route('users.block', $seller))
            ->assertRedirect(route('chat.show', $conversation));

        $this->actingAs($buyer)->postJson(route('chat.store', $conversation), ['message_text' => 'Halo'])->assertForbidden();
        $this->actingAs($seller)->postJson(route('chat.store', $conversation), ['message_text' => 'Halo'])->assertForbidden();

        $this->actingAs($buyer)->get(route('chat.show', $conversation))->assertSee('Kamu memblokir')->assertSee('Buka blokir');
        $this->actingAs($seller)->get(route('chat.show', $conversation))->assertSee('Kamu tidak bisa membalas percakapan ini.')->assertDontSee('data-chat-form', false);

        $this->actingAs($buyer)->delete(route('users.unblock', $seller));
        $this->actingAs($seller)->postJson(route('chat.store', $conversation), ['message_text' => 'Halo lagi'])->assertCreated();
    }

    public function test_tidak_bisa_memulai_chat_dengan_pengguna_yang_memblokir(): void
    {
        [$buyer, $seller, $conversation] = $this->conversation();
        $product = $conversation->product;
        UserBlock::create(['blocker_id' => $seller->user_id, 'blocked_id' => $buyer->user_id]);

        $this->actingAs($buyer)->from(route('products.show', $product))
            ->post(route('chat.start', $product))
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('error');
    }

    public function test_laporan_pengguna_masuk_admin_dan_bisa_sekalian_blokir(): void
    {
        [$buyer, $seller, $conversation] = $this->conversation();
        $conversation->messages()->create(['sender_id' => $seller->user_id, 'message_text' => 'Transfer dulu ya kak']);

        $this->actingAs($buyer)->post(route('users.report', $seller), [
            'reason' => 'penipuan', 'note' => 'Minta transfer', 'conversation_id' => $conversation->conversation_id, 'also_block' => '1',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('user_reports', ['reporter_id' => $buyer->user_id, 'reported_id' => $seller->user_id, 'conversation_id' => $conversation->conversation_id]);
        $this->assertTrue(UserBlock::existsBetween($buyer->user_id, $seller->user_id));

        $admin = $this->user('Admin', 'admin');
        $this->actingAs($admin)->get(route('admin.dashboard', ['bagian' => 'laporan', 'jenis' => 'pengguna']))
            ->assertOk()->assertSee($seller->name)->assertSee('Transfer dulu ya kak');

        $this->actingAs($admin)->patch(route('admin.user-reports.resolve', $seller));
        $this->assertSame(0, UserReport::where('status', 'baru')->count());
    }

    public function test_tidak_bisa_melapor_atau_blokir_diri_sendiri_dan_validasi(): void
    {
        $user = $this->user('Saya');
        $this->actingAs($user)->post(route('users.block', $user))->assertForbidden();
        $this->actingAs($user)->post(route('users.report', $user), ['reason' => 'spam'])->assertForbidden();
        $this->actingAs($user)->post(route('users.report', $this->user('Lain')), ['reason' => 'lainnya'])->assertSessionHasErrors('note');
    }

    private function conversation(): array
    {
        $buyer = $this->user('Pembeli');
        $seller = $this->user('Penjual');
        $product = Product::create([
            'seller_id' => $seller->user_id, 'category_id' => Category::create(['category_name' => 'Fashion'])->category_id,
            'product_name' => 'Jaket', 'description' => 'Jaket bagus untuk kuliah.', 'price' => 100000,
            'condition' => 'Bekas', 'stock' => 1, 'status' => 'tersedia',
        ]);
        $conversation = Conversation::create(['product_id' => $product->product_id, 'buyer_id' => $buyer->user_id, 'seller_id' => $seller->user_id]);

        return [$buyer, $seller, $conversation];
    }

    private function user(string $name, string $role = 'user'): User
    {
        return User::forceCreate([
            'name' => $name, 'email' => uniqid('u-').'@seklov.test', 'password' => bcrypt('password'),
            'campus' => 'UNSIKA', 'cohort' => '2023', 'is_verified' => true, 'role' => $role,
        ]);
    }
}
