<?php

namespace App\Providers;

use App\Models\UserNotification;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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

        View::composer(['components.navbar', 'notifications._modal', 'notifications.index'], function ($view) {
            if (Auth::check()) {
                $user = Auth::user();
                $notifications = $user->notifications()
                    ->with([
                        'product' => fn ($query) => $query->with([
                            'media' => fn ($mediaQuery) => $mediaQuery->where('media_type', 'foto')->orderBy('display_order'),
                        ]),
                        'negotiation',
                        'transaction',
                    ])
                    ->orderByDesc('created_at')
                    ->orderByDesc('notification_id')
                    ->get();

                $view->with([
                    'notifications' => $notifications,
                    'unreadNotificationCount' => $notifications->where('is_read', false)->count(),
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
