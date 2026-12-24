<?php

namespace Tests\Unit;

use App\Support\Rupiah;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RupiahTest extends TestCase
{
    #[DataProvider('ketikan')]
    public function test_membaca_nominal_yang_diketik(mixed $input, mixed $expected): void
    {
        $this->assertSame($expected, Rupiah::parse($input));
    }

    public static function ketikan(): array
    {
        return [
            'tanpa titik' => ['100000', '100000'],
            'titik ribuan' => ['1.000.000', '1000000'],
            'koma ribuan' => ['1,000,000', '1000000'],
            'spasi dan Rp' => [' Rp 10.000 ', '10000'],
            'koma sen dibuang' => ['100.000,00', '100000'],
            'koma di ujung' => ['100.000,', '100000'],
            'kosong' => ['', ''],
            // Tidak jelas maksudnya: dibiarkan supaya ditolak validasi, bukan ditebak.
            'titik bukan ribuan' => ['12.5', '12.5'],
            'desimal titik' => ['100000.00', '100000.00'],
            'huruf' => ['abc', 'abc'],
            'negatif' => ['-5000', '-5000'],
            'bukan teks' => [50000, 50000],
            'larik' => [['1'], ['1']],
        ];
    }

    public function test_menampilkan_nominal_dengan_titik(): void
    {
        $this->assertSame('1.000.000', Rupiah::format('1000000'));
        $this->assertSame('100.000', Rupiah::format('100.000'));
        $this->assertSame('500', Rupiah::format(500));
        $this->assertSame('0', Rupiah::format('0'));
        $this->assertSame('', Rupiah::format(null));
        $this->assertSame('', Rupiah::format(['1']));
        $this->assertSame('abc', Rupiah::format('abc'));
    }
}
