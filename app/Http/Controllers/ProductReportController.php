<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductReportController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        abort_if((int) $product->seller_id === (int) $user->user_id, 403, 'Kamu tidak bisa melaporkan barangmu sendiri.');

        $validated = $request->validate(
            [
                'reason' => ['required', Rule::in(array_keys(config('seklov.report_reasons')))],
                'note' => ['nullable', 'string', 'max:500', 'required_if:reason,lainnya'],
            ],
            [
                'reason.required' => 'Pilih alasan laporan.',
                'reason.in' => 'Alasan laporan tidak valid.',
                'note.required_if' => 'Tulis catatan untuk alasan Lainnya.',
                'note.max' => 'Catatan maksimal 500 karakter.',
            ],
        );

        $alreadyOpen = $product->reports()->where('reporter_id', $user->user_id)->where('status', 'baru')->exists();
        if ($alreadyOpen) {
            return back()->with('success', 'Kamu sudah melaporkan barang ini. Admin sedang meninjaunya.');
        }

        ProductReport::create([
            'product_id' => $product->product_id,
            'reporter_id' => $user->user_id,
            'reason' => $validated['reason'],
            'note' => $validated['note'] ?? null,
        ]);

        return back()->with('success', 'Terima kasih, laporanmu sudah dikirim ke admin.');
    }

    /** Admin: tandai semua laporan baru untuk satu barang sebagai selesai. */
    public function resolve(Product $product): RedirectResponse
    {
        $count = $product->reports()->where('status', 'baru')->update(['status' => 'selesai', 'resolved_at' => now()]);

        return redirect()
            ->route('admin.dashboard', ['bagian' => 'laporan'])
            ->with('success', "{$count} laporan untuk \"{$product->product_name}\" ditandai selesai.");
    }
}
