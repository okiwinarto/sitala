<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\NotificationLog;
use App\Services\Notification\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil pengguna dan pengaturan kanal.
     */
    public function show(): View
    {
        $user = auth()->user();
        $recentNotifications = NotificationLog::where('user_id', $user->id)
            ->latest('sent_at')
            ->take(5)
            ->get();

        return view('profile.show', compact('user', 'recentNotifications'));
    }

    /**
     * Perbarui data profil dasar pengguna.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'phone_wa' => ['nullable', 'string', 'max:25'],
            'telegram_chat_id' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
        ]);

        $user->update($validated);

        ActivityLog::log('profile.updated', $user);

        return back()->with('success', 'Profil pribadi berhasil diperbarui.');
    }

    /**
     * Ganti kata sandi pengguna.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        ActivityLog::log('password.changed', $user);

        return back()->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }

    /**
     * Simpan preferensi saluran notifikasi.
     */
    public function updateChannels(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $channels = [
            'internal' => true, // Selalu aktif sesuai PRD FR-41 & Bagian 8.2
            'email' => $request->boolean('channel_email'),
            'whatsapp' => $request->boolean('channel_whatsapp'),
            'telegram' => $request->boolean('channel_telegram'),
        ];

        $user->update([
            'channels_config' => $channels,
        ]);

        ActivityLog::log('notification_channels.updated', $user, ['channels' => $channels]);

        return back()->with('success', 'Preferensi saluran notifikasi berhasil disimpan.');
    }

    /**
     * Kirim pesan uji coba per kanal.
     */
    public function testChannel(Request $request, NotificationService $notificationService): RedirectResponse
    {
        $user = auth()->user();
        $channel = $request->input('channel');

        $recipient = match ($channel) {
            'email' => $user->email,
            'whatsapp' => $user->phone_wa,
            'telegram' => $user->telegram_chat_id,
            default => 'internal',
        };

        if ($channel !== 'internal' && empty($recipient)) {
            return back()->with('error', "Gagal: Data tujuan kanal {$channel} belum diisi di profil Anda.");
        }

        $subject = '[UJI COBA NOTIFIKASI] SI TALA RSD Sidawangi';
        $message = "Halo {$user->name}, ini adalah pesan uji coba kanal {$channel} dari Aplikasi SITALA RSD Sidawangi (".NotificationService::appDisplayHost()."). Sistem notifikasi Anda siap berfungsi.";

        $results = $notificationService->send($user, $subject, $message, null, [$channel], true);
        $log = $results[$channel] ?? null;

        if ($log && $log->status === 'failed') {
            ActivityLog::log('notification.tested_failed', $log, ['channel' => $channel, 'error' => $log->error_message]);
            return back()->with('error', "Uji coba kanal " . ucfirst($channel) . " gagal: " . ($log->error_message ?? 'Terjadi kesalahan pada gateway.'));
        }

        if ($log) {
            ActivityLog::log('notification.tested', $log, ['channel' => $channel]);
        }

        return back()->with('success', "Pesan uji coba berhasil dikirim ke kanal " . ucfirst($channel) . " ({$recipient}).");
    }
}
