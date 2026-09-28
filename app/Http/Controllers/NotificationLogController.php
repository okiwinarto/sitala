<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Services\Notification\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationLogController extends Controller
{
    /**
     * Halaman Pemantauan Log Notifikasi Seluruh Kanal bagi Admin TI.
     */
    public function index(Request $request): View
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses terbatas untuk Administrator TI.');

        $channel = $request->query('channel');
        $status = $request->query('status');
        $search = $request->query('search');

        $query = NotificationLog::with(['user', 'agreement'])->latest();

        if (!empty($channel)) {
            $query->where('channel', $channel);
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('recipient', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        // Metrik Statistik
        $totalSent = NotificationLog::where('status', 'sent')->count();
        $totalFailed = NotificationLog::where('status', 'failed')->count();
        $countInternal = NotificationLog::where('channel', 'internal')->count();
        $countEmail = NotificationLog::where('channel', 'email')->count();
        $countWa = NotificationLog::where('channel', 'whatsapp')->count();
        $countTelegram = NotificationLog::where('channel', 'telegram')->count();

        return view('logs.notifications', compact(
            'logs',
            'channel',
            'status',
            'search',
            'totalSent',
            'totalFailed',
            'countInternal',
            'countEmail',
            'countWa',
            'countTelegram'
        ));
    }

    /**
     * Kirim ulang notifikasi yang gagal.
     */
    public function resend(NotificationLog $notification, NotificationService $notificationService): RedirectResponse
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses terbatas untuk Administrator TI.');

        $success = $notificationService->resend($notification);

        if ($success) {
            return back()->with('success', "Notifikasi #{$notification->id} berhasil dikirim ulang ke {$notification->recipient}.");
        }

        return back()->with('error', "Gagal mengirim ulang notifikasi #{$notification->id}: {$notification->error_message}");
    }
}
