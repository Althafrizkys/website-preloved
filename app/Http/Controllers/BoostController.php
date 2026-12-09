<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBoost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BoostController extends Controller
{
    public function show(Product $product): View
    {
        Gate::authorize('boost', $product);

        $product->load(['activeBoost', 'media' => fn ($q) => $q->where('media_type', 'foto')->orderBy('display_order')->limit(1)]);

        return view('products.boost', [
            'product' => $product,
            'packages' => config('seklov.boost.packages'),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('boost', $product);

        $packages = config('seklov.boost.packages');
        $validated = $request->validate(
            ['days' => ['required', 'integer', Rule::in(array_keys($packages))]],
            ['days.required' => 'Pilih paket boost dulu.', 'days.in' => 'Paket boost tidak tersedia.'],
        );
        $days = (int) $validated['days'];

        // Kalau masih ada boost aktif, paket baru menyambung setelahnya.
        $startsAt = $product->activeBoost?->ends_at ?? now();

        $boost = ProductBoost::create([
            'product_id' => $product->product_id,
            'user_id' => $request->user()->user_id,
            'days' => $days,
            'price' => $packages[$days],
            'payment_method' => 'simulasi',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addDays($days),
        ]);

        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Boost aktif sampai '.$boost->ends_at->locale('id')->translatedFormat('d M Y, H:i').'. Barangmu tampil paling atas di Beranda.');
    }
}
