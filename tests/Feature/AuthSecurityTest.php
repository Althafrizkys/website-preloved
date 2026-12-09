<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role = 'user', bool $terverifikasi = true): User
    {
        $user = User::create([
            'name' => 'User Uji',
            'email' => uniqid('user-').'@student.unsika.ac.id',
            'campus' => 'UNSIKA',
            'cohort' => 2024,
            'password' => 'rahasia123',
        ]);

        $user->forceFill(['is_verified' => $terverifikasi, 'role' => $role])->save();

        return $user->fresh();
    }

    public function test_login_dikunci_setelah_5_password_salah(): void
    {
        $user = $this->buatUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah-terus']);
        }

        // Password benar pun ditolak selama masih terkunci.
        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_berhasil_mereset_hitungan_salah(): void
    {
        $user = $this->buatUser();

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah-terus']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_admin_dikunci_setelah_5_password_salah(): void
    {
        $admin = $this->buatUser('admin');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'salah-terus']);
        }

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_nonaktif_tidak_bisa_login(): void
    {
        $admin = $this->buatUser('admin');
        $admin->forceFill(['is_active' => false])->save();

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_batas_kode_otp_salah_tidak_reset_saat_kirim_ulang(): void
    {
        Mail::fake();
        $user = $this->buatUser(terverifikasi: false);
        $otp = app(OtpService::class);
        $session = ['otp_user_id' => $user->user_id];

        // 15 kode salah, dengan kode baru diterbitkan setiap 5 kali (seperti kirim ulang).
        for ($i = 0; $i < 15; $i++) {
            if ($i % 5 === 0) {
                $otp->issue($user);
            }

            $this->withSession($session)->post('/otp', ['code' => '000000']);
        }

        $kodeBenar = $otp->issue($user);

        $this->withSession($session)->post('/otp', ['code' => $kodeBenar])
            ->assertSessionHasErrors('code');

        $this->assertFalse((bool) $user->fresh()->is_verified);
    }

    public function test_user_yang_dinonaktifkan_langsung_dikeluarkan_dari_sesi(): void
    {
        $user = $this->buatUser();

        $this->actingAs($user)->get('/notifikasi')->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user->fresh())
            ->get('/notifikasi')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_aktif_tetap_bisa_mengakses(): void
    {
        $user = $this->buatUser();

        $this->actingAs($user)->get('/notifikasi')->assertOk();
        $this->assertAuthenticatedAs($user);
    }
}
