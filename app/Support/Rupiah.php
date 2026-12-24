<?php

namespace App\Support;

/**
 * Nominal Rupiah yang diketik memakai titik ribuan (100.000).
 */
class Rupiah
{
    /**
     * Mengubah ketikan menjadi angka polos: "100.000" dan "100.000,00" menjadi "100000".
     * Ketikan yang tidak jelas (mis. "12.5") dikembalikan apa adanya supaya ditolak validasi.
     */
    public static function parse(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $amount = preg_replace(['/^\s*Rp\.?/i', '/\s+/', '/,\d{0,2}$/'], '', $value);

        if (preg_match('/^\d{1,3}([.,]\d{3})+$/', $amount)) {
            return str_replace(['.', ','], '', $amount);
        }

        return ctype_digit($amount) ? $amount : $value;
    }

    /** Menampilkan nominal di kolom isian: 100000 menjadi "100.000". */
    public static function format(mixed $value): string
    {
        $amount = self::parse(is_int($value) ? (string) $value : $value);

        if (! is_string($amount)) {
            return '';
        }

        return ctype_digit($amount) ? preg_replace('/\B(?=(\d{3})+$)/', '.', $amount) : $amount;
    }
}
