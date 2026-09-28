<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Tampilan daftar seluruh notifikasi in-app untuk pengguna yang sedang login.
     */
    public function index(): View
    {
        $notifications = NotificationLog::where('user_id', auth()->id())
            ->where('channel', 'internal')
            ->with('agreement')
            ->latest()
            ->paginate(15);

        $unreadCount = NotificationLog::where('user_id', auth()->id())
            ->where('channel', 'internal')
            ->unread()
            ->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Tandai sebuah notifikasi telah dibaca.
     */
    public function markAsRead(NotificationLog $notification): RedirectResponse
    {
        if ((int) $notification->user_id === (int) auth()->id()) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->agreement_id) {
            return redirect()->route('agreements.show', $notification->agreement_id);
        }

        return back()->with('success', 'Notifikasi ditandai telah dibaca.');
    }

    /**
     * Tandai semua notifikasi in-app pengguna sebagai telah dibaca.
     */
    public function markAllAsRead(): RedirectResponse
    {
        NotificationLog::where('user_id', auth()->id())
            ->where('channel', 'internal')
            ->unread()
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi berhasil ditandai sebagai telah dibaca.');
    }

    /**
     * API JSON untuk mendapatkan badge unread count & notifikasi terbaru (polled / fetched).
     */
    public function getUnread(): JsonResponse
    {
        $unreadCount = NotificationLog::where('user_id', auth()->id())
            ->where('channel', 'internal')
            ->unread()
            ->count();

        $latest = NotificationLog::where('user_id', auth()->id())
            ->where('channel', 'internal')
            ->with('agreement')
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $latest,
        ]);
    }
}
