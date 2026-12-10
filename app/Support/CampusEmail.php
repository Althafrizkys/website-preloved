<?php

namespace App\Support;

/**
 * Format email kampus yang boleh dipakai di Seklov (daftar manual maupun login Google).
 */
class CampusEmail
{
    public const DOMAIN_UNSIKA = 'student.unsika.ac.id';

    public const DOMAIN_UBP = 'mhs.ubpkarawang.ac.id';

    /**
     * Membaca email kampus. Domain harus sama persis (bukan sekadar mengandung).
     *
     * @return array{campus: string, cohort: string, local: string}|null
     */
    public static function parse(string $email): ?array
    {
        $email = strtolower(trim($email));

        if (substr_count($email, '@') !== 1) {
            return null;
        }

        [$local, $domain] = explode('@', $email);

        // UNSIKA: NPM@student.unsika.ac.id, angkatan dari 2 digit awal NPM.
        if ($domain === self::DOMAIN_UNSIKA && preg_match('/^(\d{2})\d+$/', $local, $m)) {
            return ['campus' => 'UNSIKA', 'cohort' => '20'.$m[1], 'local' => $local];
        }

        // UBP: kodeprodi+angkatan.nama@mhs.ubpkarawang.ac.id, contoh ak24.nama.
        if ($domain === self::DOMAIN_UBP && preg_match('/^[a-z]+(\d{2})\.[a-z0-9._-]+$/', $local, $m)) {
            return ['campus' => 'UBP', 'cohort' => '20'.$m[1], 'local' => $local];
        }

        return null;
    }
}
