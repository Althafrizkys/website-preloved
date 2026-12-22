<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBoost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BoostController extends Controller
{
    /** Boost sekarang berupa modal di halaman produk; alamat lama diarahkan ke sana. */
    public function show(Product $product): RedirectResponse
    {
        abort_unless(config('seklov.boost.enabled'), 404);
        Gate::authorize('boost', $product);

        return redirect()->route('products.show', ['product' => $product, 'boost' => 'open']);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless(config('seklov.boost.enabled'), 404);
        Gate::authorize('boost', $product);

        $packages = config('seklov.boost.packages');
        $validated = $request->validate(
            ['days' => ['required', 'integer', Rule::in(array_keys($packages))]],
            ['days.required' => 'Pilih paket boost dulu.', 'days.in' => 'Paket boost tidak tersedia.'],
        );
        $days = (int) $validated['days'];

        // Baris barang dikunci supaya klik bersamaan tidak melewati batas masa boost.
        $boost = DB::transaction(function () use ($request, $product, $packages, $days): ProductBoost {
            Product::query()->whereKey($product->getKey())->lockForUpdate()->first();

            // Kalau masih ada boost aktif, paket baru menyambung setelahnya.
            $startsAt = $product->activeBoost()->first()?->ends_at ?? now();
            $endsAt = $startsAt->copy()->addDays($days);
            $maxDays = (int) config('seklov.boost.max_active_days');

            if ($endsAt->isAfter(now()->addDays($maxDays))) {
                throw ValidationException::withMessages([
                    'days' => "Total masa boost paling lama {$maxDays} hari. Pilih paket yang lebih pendek atau tunggu boost sekarang berkurang.",
                ]);
            }

            return ProductBoost::create([
                'product_id' => $product->product_id,
                'user_id' => $request->user()->user_id,
                'days' => $days,
                'price' => $packages[$days],
                'payment_method' => 'simulasi',
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);
        });

        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Boost aktif sampai '.$boost->ends_at->locale('id')->translatedFormat('d M Y, H:i').'. Barangmu tampil paling atas di Beranda.');
    }
}
