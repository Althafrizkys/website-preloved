<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Althaf Rizky',
            'email' => '2410631170172@student.unsika.ac.id',
            'npm' => '2410631170172',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $override);
    }

    public function test_unsika_valid_membuat_user(): void
    {
        $this->post('/register', $this->payload())->assertRedirect('/otp');

        $user = User::where('email', '2410631170172@student.unsika.ac.id')->first();
        $this->assertSame('UNSIKA', $user->campus);
        $this->assertSame('2024', $user->cohort);
        $this->assertSame('2410631170172', $user->npm);
        $this->assertSame('Althaf Rizky', $user->name);
        $this->assertFalse((bool) $user->is_verified);
        $this->assertNotSame('rahasia123', $user->password);
    }

    public function test_ubp_valid_dengan_nim(): void
    {
        $this->post('/register', $this->payload([
            'email' => 'ak24.reysadwiputra@mhs.ubpkarawang.ac.id',
            'npm' => '2410001',
        ]))->assertRedirect('/otp');

        $user = User::where('email', 'ak24.reysadwiputra@mhs.ubpkarawang.ac.id')->first();
        $this->assertSame('UBP', $user->campus);
        $this->assertSame('2024', $user->cohort);
        $this->assertSame('2410001', $user->npm);
    }

    public function test_ubp_tanpa_nim_ditolak(): void
    {
        $this->post('/register', $this->payload([
            'email' => 'ak24.reysadwiputra@mhs.ubpkarawang.ac.id',
            'npm' => '',
        ]))->assertSessionHasErrors('npm');

        $this->assertSame(0, User::count());
    }

    public function test_nim_ubp_tidak_harus_sama_dengan_email(): void
    {
        $this->post('/register', $this->payload([
            'email' => 'ak24.reysadwiputra@mhs.ubpkarawang.ac.id',
            'npm' => '987654',
        ]))->assertRedirect('/otp');

        $this->assertSame('987654', User::first()->npm);
    }

    public function test_nim_ubp_duplikat_ditolak(): void
    {
        $this->post('/register', $this->payload([
            'email' => 'ak24.satu@mhs.ubpkarawang.ac.id',
            'npm' => '2410001',
        ]))->assertRedirect('/otp');

        $this->post('/register', $this->payload([
            'email' => 'ak24.dua@mhs.ubpkarawang.ac.id',
            'npm' => '2410001',
        ]))->assertSessionHasErrors('npm');

        $this->assertSame(1, User::count());
    }

    public function test_email_huruf_besar_dinormalisasi(): void
    {
        $this->post('/register', $this->payload([
            'email' => ' 2410631170172@Student.Unsika.ac.id ',
        ]))->assertRedirect('/otp');

        $this->assertDatabaseHas('users', ['email' => '2410631170172@student.unsika.ac.id']);
    }

    public function test_domain_selain_kampus_ditolak(): void
    {
        $this->post('/register', $this->payload(['email' => 'budi@gmail.com']))
            ->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }

    public function test_domain_menyerupai_ditolak(): void
    {
        foreach ([
            'ak24.x@mhs.ubpkarawang.ac.id.evil.com',
            'ak24.x@evilmhs.ubpkarawang.ac.id',
            '2410631170172@student.unsika.ac.id.evil.com',
            '2410631170172@unsika.ac.id',
        ] as $email) {
            $this->post('/register', $this->payload(['email' => $email]))
                ->assertSessionHasErrors('email');
        }
        $this->assertSame(0, User::count());
    }

    public function test_npm_unsika_harus_sama_dengan_email(): void
    {
        $this->post('/register', $this->payload(['npm' => '2410631170999']))
            ->assertSessionHasErrors('npm');
    }

    public function test_npm_unsika_wajib(): void
    {
        $this->post('/register', $this->payload(['npm' => '']))
            ->assertSessionHasErrors('npm');
    }

    public function test_password_pendek_atau_beda_konfirmasi_ditolak(): void
    {
        $this->post('/register', $this->payload(['password' => 'pendek', 'password_confirmation' => 'pendek']))
            ->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['password_confirmation' => 'beda12345']))
            ->assertSessionHasErrors('password');
    }

    public function test_email_duplikat_ditolak(): void
    {
        $this->post('/register', $this->payload())->assertRedirect('/otp');
        $this->post('/register', $this->payload())->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
    }

    public function test_nama_wajib_diisi(): void
    {
        $this->post('/register', $this->payload(['name' => '   ']))
            ->assertSessionHasErrors('name');
        $this->assertSame(0, User::count());
    }

    public function test_spasi_berlebih_pada_nama_dirapikan(): void
    {
        $this->post('/register', $this->payload(['name' => '  Althaf   Rizky  ']))->assertRedirect('/otp');

        $this->assertSame('Althaf Rizky', User::first()->name);
    }
}
