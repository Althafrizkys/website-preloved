<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_setiap_bagian_dashboard_admin_tampil_dengan_data_demo(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();

        $sections = [
            'ringkasan' => 'Transaksi terbaru',
            'titik-cod' => 'Daftar titik COD',
            'produk' => 'Moderasi produk penjual',
            'transaksi' => 'Monitoring transaksi COD',
            'pengguna' => 'Akun &amp; role pengguna',
        ];

        foreach ($sections as $bagian => $heading) {
            $this->actingAs($admin)
                ->get(route('admin.dashboard', ['bagian' => $bagian]))
                ->assertOk()
                ->assertSee('Dashboard admin')
                ->assertSee($heading, false);
        }
    }

    public function test_bagian_tidak_dikenal_kembali_ke_ringkasan(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['bagian' => 'ngawur']))
            ->assertOk()
            ->assertSee('Transaksi terbaru');
    }
}
