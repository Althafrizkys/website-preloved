<?php

namespace App\Http\Controllers;

use App\Models\CampusMeetingPoint;
use Illuminate\View\View;

class HelpController extends Controller
{
    /** Daftar topik Pusat bantuan: slug => [judul, ringkasan, warna ikon]. */
    public const TOPICS = [
        'cara-jual-beli' => ['Cara jual & beli', 'Pasang barang, nego, dan checkout COD.', 'bg-[#dcefe6] text-[#00523f]'],
        'aman-cod' => ['Panduan aman COD', 'Tips bertemu, cek barang, dan bayar.', 'bg-[#fff3d6] text-[#8a6500]'],
        'titik-cod' => ['Titik COD kampus', 'Daftar lokasi resmi UNSIKA & UBP.', 'bg-[#e0efff] text-[#0b5394]'],
        'syarat-ketentuan' => ['Syarat & ketentuan', 'Aturan memakai Seklov.', 'bg-[#e4eee9] text-[#3f5249]'],
        'kebijakan-privasi' => ['Kebijakan privasi', 'Data apa yang kami simpan dan untuk apa.', 'bg-[#e4eee9] text-[#3f5249]'],
    ];

    public function index(): View
    {
        return view('help.index', ['topics' => self::TOPICS]);
    }

    public function show(string $topic): View
    {
        abort_unless(array_key_exists($topic, self::TOPICS), 404);

        $meetingPoints = $topic === 'titik-cod'
            ? CampusMeetingPoint::query()->where('is_active', true)->orderBy('campus')->orderBy('point_name')->get()->groupBy('campus')
            : collect();

        return view('help.show', [
            'topics' => self::TOPICS,
            'topic' => $topic,
            'meetingPoints' => $meetingPoints,
        ]);
    }
}
