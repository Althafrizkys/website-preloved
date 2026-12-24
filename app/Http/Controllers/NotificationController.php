<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $role = in_array($request->query('peran'), ['penjual', 'pembeli'], true)
            ? $request->query('peran')
            // Buka sisi yang punya notifikasi terbaru, yang belum dibaca lebih dulu.
            : ($user->notifications()->whereNotNull('role')->orderBy('is_read')->latestFirst()->value('role') ?? 'pembeli');
        $type = in_array($request->query('jenis'), ['negosiasi', 'transaksi', 'favorit'], true)
            ? $request->query('jenis')
            : 'semua';
        $status = $request->query('status') === 'belum_dibaca' ? 'belum_dibaca' : 'semua';

        $notifications = $user->notifications()
            ->where('role', $role)
            ->when($status === 'belum_dibaca', fn ($query) => $query->unread())
            // Pengingat COD tampil bersama transaksi.
            ->when($type !== 'semua', fn ($query) => $query->whereIn(
                'notification_type',
                $type === 'transaksi' ? ['transaksi', 'pengingat_cod'] : [$type],
            ))
            ->withCardRelations()
            ->latestFirst()
            ->paginate(20)
            ->withQueryString()
            ->appends('peran', $role);
        $unreadCount = $user->notifications()->unread()->count();

        if ($request->ajax() && ! $request->hasHeader('X-Requested-Full-Page')) {
            return response()->json([
                'notifications' => $notifications->items(),
                'unread_count' => $unreadCount,
            ]);
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filters' => ['peran' => $role, 'jenis' => $type, 'status' => $status],
        ]);
    }

    public function markAsRead(Request $request, UserNotification $notification): JsonResponse|RedirectResponse
    {
        if ((int) $notification->user_id !== (int) $request->user()->user_id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        $unreadCount = $request->user()->notifications()->where('is_read', false)->count();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return back();
    }

    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $query = $request->user()->notifications()->where('is_read', false);

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        $query->update(['is_read' => true]);

        $unreadCount = $request->user()->notifications()->where('is_read', false)->count();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return back();
    }
}
