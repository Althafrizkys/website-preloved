<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\PhotoResolution;
use App\Services\PhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, PhotoService $photos): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', new PhotoResolution],
        ]);

        $user = $request->user();
        $oldPhoto = $user->profile_photo;

        if ($request->hasFile('profile_photo')) {
            $data['profile_photo'] = $photos->store($request->file('profile_photo'), 'profiles');
        }

        $user->update($data);

        if (isset($data['profile_photo']) && $oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()->route('profile.me')->with('success', 'Profil berhasil diperbarui.');
    }

    public function me(Request $request): View
    {
        return $this->render($request, $request->user());
    }

    public function show(Request $request, User $user): View|RedirectResponse
    {
        // Buka toko sendiri lewat /toko/{id} -> arahkan ke halaman pribadi
        if ($request->user()?->user_id === $user->user_id) {
            return redirect()->route('profile.me', $request->query());
        }

        // Toko akun yang dinonaktifkan hanya terbuka untuk admin.
        abort_unless($user->is_active || $request->user()?->isAdmin(), 404);

        // Tamu bisa melihat profil dan barangnya. Wishlist dan ulasan memuat nama pengguna lain, jadi perlu login.
        if (! $request->user() && in_array($request->query('tab'), ['wishlist', 'reviews'], true)) {
            return redirect()->guest(route('login'));
        }

        return $this->render($request, $user);
    }

    private function render(Request $request, User $user): View
    {
        $isOwner = $request->user()?->user_id === $user->user_id;

        $allowedTabs = $isOwner ? ['shop', 'wishlist', 'favorit', 'reviews'] : ['shop', 'wishlist', 'reviews'];
        $tab = in_array($request->query('tab'), $allowedTabs, true)
            ? $request->query('tab')
            : 'shop';

        $productsQuery = fn () => $user->products()->available();
        $wishlistsQuery = fn () => $user->wishlistRequests()
            ->when(! $isOwner, fn ($q) => $q->where('status', 'aktif')->where('expired_at', '>', now()));
        $ratingsQuery = fn () => $user->receivedRatings();
        $favoritesQuery = fn () => $user->favoriteProducts()
            ->where('products.status', '!=', 'diarsipkan')
            ->whereHas('seller', fn ($seller) => $seller->where('is_active', true));

        $counts = [
            'shop' => $productsQuery()->count(),
            'wishlist' => $wishlistsQuery()->count(),
            'reviews' => $ratingsQuery()->count(),
            'favorit' => $isOwner ? $favoritesQuery()->count() : 0,
            // Transaksi COD yang sudah selesai, sebagai pembeli maupun penjual.
            'cod_done' => \App\Models\Transaction::query()
                ->where(fn ($q) => $q->where('buyer_id', $user->user_id)->orWhere('seller_id', $user->user_id))
                ->whereIn('transaction_status', ['selesai', 'completed'])
                ->count(),
        ];

        $items = match ($tab) {
            'shop' => $productsQuery()
                ->with([
                    'media' => fn ($q) => $q->where('media_type', 'foto'),
                    'category',
                    'seller:user_id,name,campus',
                ])
                ->withBoostFlag()
                ->latest('created_at')
                ->paginate(12)
                ->withQueryString(),
            'favorit' => $favoritesQuery()
                ->with([
                    'media' => fn ($q) => $q->where('media_type', 'foto'),
                    'category',
                    'seller:user_id,name,campus',
                ])
                ->withBoostFlag()
                ->orderByDesc('product_favorites.created_at')
                ->paginate(12)
                ->withQueryString(),
            'wishlist' => $wishlistsQuery()
                ->with('category')
                ->latest('created_at')
                ->paginate(12)
                ->withQueryString(),
            'reviews' => $ratingsQuery()
                ->with([
                    'transaction.items.product.media' => fn ($q) => $q->where('media_type', 'foto'),
                    'transaction.items.product.seller:user_id,is_active',
                    'transaction.items.wishlistRequest:request_id,image',
                ])
                ->orderByDesc('created_at')
                ->get(),
        };

        $reviewers = $tab === 'reviews'
            ? User::whereIn('user_id', $items->pluck('reviewer_id'))->get()->keyBy('user_id')
            : collect();

        return view('profile.show', [
            'user' => $user,
            'isOwner' => $isOwner,
            'tab' => $tab,
            'items' => $items,
            'counts' => $counts,
            'reviewers' => $reviewers,
            'ratingAvg' => round((float) $ratingsQuery()->avg('stars'), 1),
        ]);
    }
}
