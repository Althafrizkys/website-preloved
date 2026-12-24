<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const POPUP_NOTIFICATIONS_PER_ROLE = 15;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Semua ->links() memakai tampilan pagination bergaya Seklov.
        Paginator::defaultView('pagination::seklov');

        // Isi kolom teks tanpa spasi di tepi. Parameter berbentuk array (?q[]=x) dianggap kosong, bukan error.
        Request::macro('text', function (string $key): string {
            /** @var Request $this */
            $value = $this->input($key);

            return is_string($value) ? trim($value) : '';
        });

        // Batas kiriman per pengguna. Angkanya jauh di atas pemakaian wajar.
        foreach (['kirim-pesan' => 30, 'kirim-tawaran' => 10, 'buat-pesanan' => 10] as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($perMinute)
                ->by($name.':'.$request->user()?->user_id)
                ->response(function (Request $request, array $headers) {
                    $message = 'Terlalu banyak kiriman. Tunggu sebentar lalu coba lagi.';

                    return $request->expectsJson()
                        ? response()->json(['message' => $message], 429, $headers)
                        : back()->with('error', $message);
                }));
        }

        // Popup notifikasi disertakan dari navbar, jadi datanya cukup dimuat sekali di sini.
        View::composer('components.navbar', function ($view) {
            if (Auth::check()) {
                $user = Auth::user();
                // Popup punya tab penjual dan pembeli, jadi keduanya diambil terpisah supaya tidak ada tab yang kosong.
                $latest = fn (string $role) => $user->notifications()
                    ->where('role', $role)
                    ->withCardRelations()
                    ->latestFirst()
                    ->limit(self::POPUP_NOTIFICATIONS_PER_ROLE)
                    ->get();

                $view->with([
                    'notifications' => $latest('penjual')->concat($latest('pembeli')),
                    'unreadNotificationCount' => $user->notifications()->unread()->count(),
                    'cartCount' => \App\Models\CartItem::query()->where('user_id', $user->user_id)->count(),
                    'unreadChatCount' => \App\Models\Message::query()->unreadFor($user)->count(),
                ]);
            } else {
                $view->with([
                    'notifications' => collect(),
                    'unreadNotificationCount' => 0,
                    'cartCount' => 0,
                    'unreadChatCount' => 0,
                ]);
            }
        });
    }
}
