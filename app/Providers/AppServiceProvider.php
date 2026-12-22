<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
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
                ]);
            } else {
                $view->with([
                    'notifications' => collect(),
                    'unreadNotificationCount' => 0,
                    'cartCount' => 0,
                ]);
            }
        });
    }
}
