<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /** Tambah/hapus barang dari daftar favorit (tombol hati). */
    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $result = $user->favoriteProducts()->toggle($product->product_id);
        $favorited = in_array($product->product_id, $result['attached'], false);

        if ($request->expectsJson()) {
            return response()->json([
                'favorited' => $favorited,
                'count' => $product->favoritedBy()->count(),
            ]);
        }

        return back()->with('success', $favorited ? 'Barang disimpan ke favorit.' : 'Barang dihapus dari favorit.');
    }
}
