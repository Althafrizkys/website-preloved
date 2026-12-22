<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'services.google.client_id' => 'client-id-test',
            'services.google.client_secret' => 'client-secret-test',
            'services.google.redirect' => null,
        ]);
    }

    private function fakeGoogle(string $email, string $sub = 'google-123', bool $verified = true, string $name = 'Althaf Rizky'): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token-abc']),
            'openidconnect.googleapis.com/*' => Http::response([
                'sub' => $sub,
                'email' => $email,
                'email_verified' => $verified,
                'name' => $name,
            ]),
        ]);
    }

    private function googleCallback(): \Illuminate\Testing\TestResponse
    {
        return $this->withSession(['google_oauth_state' => 'state-ok'])
            ->get(route('google.callback', ['state' => 'state-ok', 'code' => 'kode']));
    }

    public function test_tombol_google_tampil_jika_diaktifkan_dan_tersembunyi_jika_tidak(): void
    {
        $this->get('/login')->assertSee('Masuk dengan Google')->assertSee(route('google.redirect'), false);
        $this->get('/register')->assertSee('Daftar dengan Google');

        config(['services.google.client_id' => null]);
        $this->get('/login')->assertDontSee('Masuk dengan Google');
    }

    public function test_redirect_ke_google_dengan_state(): void
    {
        $response = $this->get(route('google.redirect'));

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('client_id=client-id-test', $location);
        $this->assertStringContainsString(urlencode(route('google.callback')), $location);
        $this->assertNotEmpty(session('google_oauth_state'));
    }

    public function test_state_salah_ditolak(): void
    {
        $this->withSession(['google_oauth_state' => 'asli'])
            ->get(route('google.callback', ['state' => 'palsu', 'code' => 'x']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_email_selain_format_kampus_ditolak(): void
    {
        foreach (['althaf@gmail.com', 'nama@student.unsika.ac.id', 'dosen@unsika.ac.id', 'x@mhs.ubpkarawang.ac.id.evil.com'] as $email) {
            $this->fakeGoogle($email);
            $this->googleCallback()
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors([
                    'google' => 'Login Google hanya untuk email kampus UNSIKA (@student.unsika.ac.id) atau UBP (@mhs.ubpkarawang.ac.id).',
                ]);
        }

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_email_belum_diverifikasi_google_ditolak(): void
    {
        $this->fakeGoogle('2410631170172@student.unsika.ac.id', verified: false);

        $this->googleCallback()->assertSessionHasErrors([
            'google' => 'Google belum memverifikasi alamat email ini. Pastikan email kampus sudah terverifikasi di akun Google.',
        ]);
        $this->assertGuest();
    }

    public function test_akun_baru_wajib_lengkapi_data_lalu_masuk(): void
    {
        $this->fakeGoogle('2410631170172@student.unsika.ac.id');

        $this->googleCallback()->assertRedirect(route('google.complete'));
        $this->assertGuest();

        $this->get(route('google.complete'))
            ->assertOk()
            ->assertSee('Satu langkah lagi')
            ->assertSee('2410631170172@student.unsika.ac.id')
            ->assertSee('Althaf Rizky');

        // NPM tidak sama dengan email UNSIKA, dan syarat belum disetujui.
        $this->post(route('google.complete'), ['name' => 'Althaf', 'npm' => '999', 'gender' => 'Laki-laki'])
            ->assertSessionHasErrors(['npm', 'terms']);
        $this->assertGuest();

        $this->post(route('google.complete'), [
            'name' => 'Muhammad Althaf',
            'npm' => '2410631170172',
            'gender' => 'Laki-laki',
            'terms' => '1',
        ])->assertRedirect('/');

        $user = User::where('email', '2410631170172@student.unsika.ac.id')->first();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('UNSIKA', $user->campus);
        $this->assertSame('2024', $user->cohort);
        $this->assertSame('Laki-laki', $user->gender);
        $this->assertTrue((bool) $user->is_verified);
    }

    public function test_akun_baru_ubp_isi_nim_bebas(): void
    {
        $this->fakeGoogle('sd24.naylaakmalia@mhs.ubpkarawang.ac.id', 'google-ubp', name: 'Nayla Akmalia');
        $this->googleCallback()->assertRedirect(route('google.complete'));

        $this->get(route('google.complete'))
            ->assertOk()
            ->assertSee('sd24.naylaakmalia@mhs.ubpkarawang.ac.id');

        $this->post(route('google.complete'), ['name' => 'Nayla Akmalia', 'npm' => '24416255201001', 'gender' => 'Perempuan', 'terms' => '1'])
            ->assertRedirect('/');

        $user = User::where('google_id', 'google-ubp')->firstOrFail();
        $this->assertSame('UBP', $user->campus);
        $this->assertSame('2024', $user->cohort);
    }

    public function test_halaman_lengkapi_tanpa_sesi_google_kembali_ke_login(): void
    {
        $this->get(route('google.complete'))->assertRedirect(route('login'));
        $this->post(route('google.complete'), ['name' => 'X'])->assertRedirect(route('login'));
    }

    public function test_akun_lama_langsung_masuk_dan_terhubung(): void
    {
        $user = User::forceCreate([
            'name' => 'Althaf',
            'email' => '2410631170172@student.unsika.ac.id',
            'npm' => '2410631170172',
            'password' => bcrypt('rahasia123'),
            'campus' => 'UNSIKA',
            'cohort' => '2024',
            'is_verified' => false,
            'role' => 'user',
        ]);
        $this->fakeGoogle('2410631170172@student.unsika.ac.id');

        $this->googleCallback()->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->fresh()->google_id);
        $this->assertTrue((bool) $user->fresh()->is_verified);
    }

    public function test_password_dari_pendaftaran_yang_belum_otp_tidak_berlaku_setelah_masuk_google(): void
    {
        Mail::fake();
        $email = '2410631170172@student.unsika.ac.id';

        // Orang lain mendaftar memakai email korban, tanpa bisa memverifikasi OTP.
        $this->post(route('register'), [
            'name' => 'Penyerang',
            'email' => $email,
            'npm' => '2410631170172',
            'password' => 'password-penyerang',
            'password_confirmation' => 'password-penyerang',
        ])->assertRedirect(route('otp.show'));

        // Pemilik email yang asli masuk lewat Google.
        $this->fakeGoogle($email);
        $this->googleCallback()->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post(route('logout'));

        $this->post(route('login'), ['email' => $email, 'password' => 'password-penyerang'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_akun_yang_sudah_terverifikasi_tetap_berlaku_setelah_masuk_google(): void
    {
        $email = '2410631170172@student.unsika.ac.id';
        User::forceCreate([
            'name' => 'Althaf',
            'email' => $email,
            'npm' => '2410631170172',
            'password' => bcrypt('rahasia123'),
            'campus' => 'UNSIKA',
            'cohort' => '2024',
            'is_verified' => true,
            'role' => 'user',
        ]);

        $this->fakeGoogle($email);
        $this->googleCallback()->assertRedirect('/');
        $this->post(route('logout'));

        $this->post(route('login'), ['email' => $email, 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        User::forceCreate([
            'name' => 'Althaf',
            'email' => '2410631170172@student.unsika.ac.id',
            'password' => bcrypt('rahasia123'),
            'campus' => 'UNSIKA',
            'cohort' => '2024',
            'is_verified' => true,
            'is_active' => false,
            'role' => 'user',
        ]);
        $this->fakeGoogle('2410631170172@student.unsika.ac.id');

        $this->googleCallback()->assertSessionHasErrors('google');
        $this->assertGuest();
    }
}
