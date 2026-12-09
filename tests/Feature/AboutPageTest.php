<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_tentang_kami_bisa_dibuka_tamu(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Dari mahasiswa, untuk mahasiswa.')
            ->assertSee('Kenapa Seklov?')
            ->assertSee('Di balik Seklov')
            ->assertSee('seklov.app@gmail.com');
    }

    public function test_footer_beranda_menautkan_tentang_kami(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('about'), false)
            ->assertSee('Pusat bantuan');
    }
}
