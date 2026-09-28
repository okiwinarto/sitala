<?php

namespace App\Services\Notification;

use App\Models\Agreement;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\Notification\Channels\EmailChannel;
use App\Services\Notification\Channels\InternalChannel;
use App\Services\Notification\Channels\TelegramChannel;
use App\Services\Notification\Channels\WhatsappChannel;

class NotificationService
{
    protected array $channels;

    public function __construct()
    {
        $this->channels = [
            'internal' => new InternalChannel(),
            'email' => new EmailChannel(),
            'telegram' => new TelegramChannel(),
            'whatsapp' => new WhatsappChannel(),
        ];
    }

    /**
     * Kirim notifikasi ke seorang pengguna melalui seluruh kanal aktif pilihannya.
     */
    public function send(User $user, string $subject, string $message, ?Agreement $agreement = null, array $onlyChannels = []): array
    {
        $userConfig = $user->channels_config ?? ['internal' => true, 'email' => true];
        $results = [];

        foreach ($this->channels as $channelKey => $adapter) {
            // Jika ada filter spesifik kanal, cek apakah termasuk
            if (!empty($onlyChannels) && !in_array($channelKey, $onlyChannels, true)) {
                continue;
            }

            // Cek apakah kanal diaktifkan oleh pengguna (default true untuk internal)
            $isEnabled = $channelKey === 'internal' || !empty($userConfig[$channelKey]);
            if (!$isEnabled) {
                continue;
            }

            // Eksekusi pengiriman melalui adapter
            $res = $adapter->send($user, $subject, $message, $agreement);

            // Simpan riwayat pengiriman ke notification_logs
            $log = NotificationLog::create([
                'user_id' => $user->id,
                'agreement_id' => $agreement?->id,
                'channel' => $channelKey,
                'recipient' => $res['recipient'] ?? ($user->email ?: $user->name),
                'subject' => $subject,
                'message' => $message,
                'status' => $res['status'],
                'error_message' => $res['error_message'],
                'sent_at' => $res['status'] === 'sent' ? now() : null,
            ]);

            $results[$channelKey] = $log;
        }

        return $results;
    }

    /**
     * Kirim notifikasi massal ke seluruh pengguna dengan peran tertentu.
     */
    public function sendToRoles(array $roles, string $subject, string $message, ?Agreement $agreement = null, array $onlyChannels = []): int
    {
        $users = User::active()->whereIn('role', $roles)->get();
        $count = 0;

        foreach ($users as $user) {
            $this->send($user, $subject, $message, $agreement, $onlyChannels);
            $count++;
        }

        return $count;
    }

    /**
     * Kirim ulang (resend) notifikasi yang gagal.
     */
    public function resend(NotificationLog $log): bool
    {
        $user = $log->user;
        if (!$user) {
            $log->update([
                'status' => 'failed',
                'error_message' => 'Pengguna penerima notifikasi sudah tidak ditemukan.',
            ]);
            return false;
        }

        $adapter = $this->channels[$log->channel] ?? null;
        if (!$adapter) {
            $log->update([
                'status' => 'failed',
                'error_message' => "Adapter kanal '{$log->channel}' tidak tersedia.",
            ]);
            return false;
        }

        $res = $adapter->send($user, $log->subject, $log->message, $log->agreement);

        $log->update([
            'status' => $res['status'],
            'error_message' => $res['error_message'],
            'sent_at' => $res['status'] === 'sent' ? now() : null,
        ]);

        return $res['status'] === 'sent';
    }
}
