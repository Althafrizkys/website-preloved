<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FavoriteController extends Controller
{
    /** Tambah/hapus barang dari daftar favorit (tombol hati). */
    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        // Barang yang sudah tidak tayang tidak bisa disimpan, tapi yang terlanjur disimpan tetap bisa dilepas.
        if (! $user->favoriteProducts()->whereKey($product->product_id)->exists()) {
            Gate::authorize('view', $product);
        }

        $result = $user->favoriteProducts()->toggle($product->product_id);
        $favorited = in_array($product->product_id, $result['attached'], false);

        if ($favorited && (int) $product->seller_id !== (int) $user->user_id) {
            $this->notifySeller($product);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'favorited' => $favorited,
                'count' => $product->favoritedBy()->count(),
            ]);
        }

        return back()->with('success', $favorited ? 'Barang disimpan ke favorit.' : 'Barang dihapus dari favorit.');
    }

    /**
     * Beri tahu penjual tanpa menyebut siapa yang menyimpan (favorit bersifat pribadi).
     * Kalau masih ada notifikasi favorit yang belum dibaca untuk barang ini, notifikasi itu diperbarui.
     */
    private function notifySeller(Product $product): void
    {
        $count = $product->favoritedBy()->count();
        $attributes = [
            'title' => 'Barangmu difavoritkan — '.$product->product_name,
            'message' => $count > 1
                ? $count.' orang menyimpan "'.$product->product_name.'" ke favorit.'.(config('seklov.boost.enabled') ? ' Pertimbangkan boost supaya cepat laku.' : '')
                : 'Seseorang menyimpan "'.$product->product_name.'" ke favorit.',
        ];

        $existing = UserNotification::query()
            ->where('user_id', $product->seller_id)
            ->where('product_id', $product->product_id)
            ->where('notification_type', 'favorit')
            ->where('is_read', false)
            ->latest('created_at')
            ->first();

        if ($existing) {
            $existing->forceFill($attributes + ['created_at' => now()])->save();

            return;
        }

        UserNotification::create($attributes + [
            'user_id' => $product->seller_id,
            'product_id' => $product->product_id,
            'role' => 'penjual',
            'notification_type' => 'favorit',
            'original_price' => (int) $product->price,
        ]);
    }
}
