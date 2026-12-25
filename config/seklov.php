<?php

return [
    // Paket boost (hari => harga Rupiah). Pembayaran masih simulasi.
    'boost' => [
        // Dimatikan sampai payment gateway siap. Selama mati, Boost tidak tampil dan tidak bisa dibeli.
        'enabled' => env('SEKLOV_BOOST_ENABLED', false),
        'packages' => [
            3 => 2000,
            5 => 4000,
            7 => 5000,
        ],
        // Paket bisa disambung, tapi total masa boost dari sekarang tidak boleh lebih dari ini.
        'max_active_days' => 14,
    ],

    // Alasan laporan barang: kunci => [label, penjelasan].
    'report_reasons' => [
        'penipuan' => ['Penipuan', 'Penjual minta transfer di luar COD atau barangnya tidak ada.'],
        'terlarang' => ['Barang terlarang', 'Barang ilegal, berbahaya, palsu, atau jasa joki tugas.'],
        'info_palsu' => ['Foto atau info palsu', 'Foto bukan milik penjual atau kondisinya tidak sesuai.'],
        'harga' => ['Harga tidak wajar', 'Harga jauh dari wajar atau menyesatkan.'],
        'lainnya' => ['Lainnya', 'Jelaskan di catatan.'],
    ],

    // Alasan laporan pengguna (dari chat): kunci => [label, penjelasan].
    'user_report_reasons' => [
        'penipuan' => ['Penipuan', 'Minta transfer di luar COD, tidak datang, atau barang palsu.'],
        'pelecehan' => ['Kata kasar atau pelecehan', 'Menghina, mengancam, atau mengirim pesan tidak pantas.'],
        'spam' => ['Spam', 'Mengirim pesan berulang, promosi, atau tautan mencurigakan.'],
        'akun_palsu' => ['Akun palsu', 'Bukan mahasiswa atau menyamar sebagai orang lain.'],
        'lainnya' => ['Lainnya', 'Jelaskan di catatan.'],
    ],

    // Alasan pembatalan pesanan per pihak: kunci => label. Label ikut terkirim ke pihak lain.
    // 'lainnya' memakai teks yang ditulis sendiri.
    'cancel_reasons' => [
        'pembeli' => [
            'berubah_pikiran' => 'Berubah pikiran',
            'jadwal' => 'Jadwal atau titik COD tidak cocok',
            'barang_lain' => 'Sudah dapat barang lain',
            'salah_pesan' => 'Salah pesan atau ingin mengubah pesanan',
            'tidak_membalas' => 'Penjual tidak membalas',
            'lainnya' => 'Lainnya',
        ],
        'penjual' => [
            'sudah_terjual' => 'Barang sudah terjual di tempat lain',
            'rusak' => 'Barang rusak atau tidak layak dijual',
            'jadwal' => 'Jadwal atau titik COD tidak cocok',
            'salah_info' => 'Harga atau info barang salah',
            'tidak_membalas' => 'Pembeli tidak membalas',
            'lainnya' => 'Lainnya',
        ],
        'admin' => [
            'melanggar' => 'Barang atau pesanan melanggar aturan Seklov',
            'laporan' => 'Ada laporan yang sedang ditinjau',
            'permintaan' => 'Atas permintaan pembeli atau penjual',
            'lainnya' => 'Lainnya',
        ],
    ],

    'products' => [
        // Satuan untuk kolom "Lama pemakaian" di form jual barang.
        'usage_units' => ['hari', 'minggu', 'bulan', 'tahun'],
        'name_max' => 120,
        'price_min' => 1000,
        'price_max' => 99999999,
        'description_min' => 20,
        'description_max' => 2000,
        'max_photos' => 5,
        'photo_max_kb' => 2048,
        'video_max_kb' => 20480,
        'conditions' => [
        'Baru',
        'Seperti Baru',
        'Bekas',
        ],
    ],
    // Jalur pengiriman email. 'deferred': dikirim sesudah halaman tampil, tanpa worker.
    // 'database': lewat tabel jobs dan dicoba ulang kalau gagal, tetapi butuh `php artisan queue:work database` yang selalu berjalan.
    'mail_queue' => env('SEKLOV_MAIL_QUEUE', 'deferred'),
    // Pengingat COD H-1: dikirim saat jadwal COD tinggal 24 jam lagi atau kurang.
    'cod_reminder' => [
        'hours_before' => 24,
        // Cadangan tanpa cron: dicek saat website dibuka, paling sering tiap 10 menit.
        'web_fallback' => env('SEKLOV_COD_REMINDER_FALLBACK', true),
        'web_fallback_minutes' => 10,
    ],
    'negotiations' => [
        'minimum_price' => 1000,
        'minimum_price_percent' => 30,
    ],
];
