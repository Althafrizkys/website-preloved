<?php

namespace Tests\Feature;

use App\Models\RewardRecord;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('rewards.index'))->assertRedirect(route('login'));
    }

    public function test_halaman_kosong_tetap_terbuka(): void
    {
        $this->actingAs($this->createUser('Baru'))
            ->get(route('rewards.index'))
            ->assertOk()
            ->assertSee('Belum ada poin');
    }

    public function test_total_semua_halaman_dan_hanya_poin_milik_sendiri(): void
    {
        $user = $this->createUser('Pemilik');
        for ($i = 1; $i <= 12; $i++) {
            $this->giveReward($user, "Riwayat nomor-{$i}.");
        }
        $this->giveReward($this->createUser('Orang Lain'), 'Milik orang lain');

        $this->actingAs($user)->get(route('rewards.index'))
            ->assertOk()
            ->assertViewHas('totalPoints', 300)
            ->assertSeeInOrder(['Riwayat nomor-12.', 'Riwayat nomor-3.'])
            ->assertDontSee('Riwayat nomor-2.')
            ->assertDontSee('Milik orang lain');

        $this->actingAs($user)->get(route('rewards.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('totalPoints', 300)
            ->assertSee('Riwayat nomor-2.');
    }

    public function test_popup_setelah_rating_menuju_halaman_poin(): void
    {
        $buyer = $this->createUser('Pembeli');
        $transaction = Transaction::forceCreate([
            'buyer_id' => $buyer->user_id,
            'seller_id' => $this->createUser('Penjual')->user_id,
            'total_price' => 50000,
            'transaction_status' => 'selesai',
        ]);

        $this->actingAs($buyer)
            ->followingRedirects()
            ->post(route('transactions.rating', $transaction), ['rating' => 5])
            ->assertOk()
            ->assertSee('Lihat Poin Saya')
            ->assertSee('href="'.route('rewards.index').'"', false);

        $this->get(route('rewards.index'))->assertOk()->assertViewHas('totalPoints', 25);
    }

    private function giveReward(User $user, string $description): void
    {
        RewardRecord::create(['user_id' => $user->user_id, 'points' => 25, 'reward_type' => 'poin', 'description' => $description]);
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
}
