<?php

namespace Tests\Feature;

use App\Models\CampusMeetingPoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_pusat_bantuan_dan_semua_topik_bisa_dibuka_tamu(): void
    {
        $this->get(route('help.index'))->assertOk()->assertSee('Pusat bantuan')->assertSee('Panduan aman COD');

        foreach (['cara-jual-beli' => 'Menjual barang', 'aman-cod' => 'Cek barang sebelum bayar', 'titik-cod' => 'Lokasi pertemuan resmi', 'syarat-ketentuan' => 'Barang yang dijual', 'kebijakan-privasi' => 'Data yang kami kumpulkan'] as $slug => $text) {
            $this->get(route('help.show', $slug))->assertOk()->assertSee($text);
        }
    }

    public function test_topik_tidak_dikenal_404(): void
    {
        $this->get('/bantuan/ngawur')->assertNotFound();
    }

    public function test_titik_cod_hanya_menampilkan_yang_aktif(): void
    {
        CampusMeetingPoint::create(['campus' => 'UNSIKA', 'point_name' => 'Perpustakaan Pusat', 'address_description' => 'Lobi', 'is_active' => true]);
        CampusMeetingPoint::create(['campus' => 'UBP', 'point_name' => 'Gudang Tutup', 'address_description' => 'Belakang', 'is_active' => false]);

        $this->get(route('help.show', 'titik-cod'))
            ->assertSee('Perpustakaan Pusat')
            ->assertDontSee('Gudang Tutup');
    }
}
