<?php

namespace App\Services\Notification;

use App\Jobs\SendNotificationJob;
use App\Models\Agreement;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\Notification\Channels\EmailChannel;
use App\Services\Notification\Channels\InternalChannel;
use App\Services\Notification\Channels\TelegramChannel;
use App\Services\Notification\Channels\WhatsappChannel;
use Throwable;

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
     * Dapatkan host aplikasi produksi untuk ditampilkan di pesan notifikasi (cegah localhost).
     */
    public static function appDisplayHost(): string
    {
        $appUrl = (string) config('app.url', '');
        $host = parse_url($appUrl, PHP_URL_HOST);

        if (! is_string($host) || $host === '' || in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
            return 'sitala.okiwinarto.com';
        }

        return $host;
    }

    /**
     * Teks ajakan login standar untuk seluruh notifikasi SI TALA.
     */
    public static function loginActionText(): string
    {
        return 'Silakan login ke Aplikasi SITALA di '.self::appDisplayHost().' untuk tindakan selengkapnya.';
    }

    /**
     * Kirim notifikasi ke seorang pengguna melalui seluruh kanal aktif pilihannya.
     * Kanal eksternal dikirim secara asinkron melalui Database Queue Worker (kecuali $sync = true).
     */
    public function send(User $user, string $subject, string $message, ?Agreement $agreement = null, array $onlyChannels = [], bool $sync = false): array
    {
        $userConfig = $user->channels_config ?? ['internal' => true, 'email' => true];
        $results = [];

        foreach ($this->channels as $channelKey => $adapter) {
            if (!empty($onlyChannels) && !in_array($channelKey, $onlyChannels, true)) {
                continue;
            }

            $isEnabled = !empty($onlyChannels) || $channelKey === 'internal' || !empty($userConfig[$channelKey]);
            if (!$isEnabled) {
                continue;
            }

            if ($channelKey === 'internal' || $sync) {
                $res = $this->executeAdapterSafely($adapter, $user, $subject, $message, $agreement);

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
                continue;
            }

            $defaultRecipient = match ($channelKey) {
                'email' => $user->email ?: '(Email Kosong)',
                'whatsapp' => $user->phone_wa ?: '(Nomor WhatsApp Belum Diisi)',
                'telegram' => $user->telegram_chat_id ?: '(Telegram Chat ID Belum Diisi)',
                default => $user->email ?: $user->name,
            };

            $log = NotificationLog::create([
                'user_id' => $user->id,
                'agreement_id' => $agreement?->id,
                'channel' => $channelKey,
                'recipient' => $defaultRecipient,
                'subject' => $subject,
                'message' => $message,
                'status' => 'pending',
                'error_message' => null,
                'sent_at' => null,
            ]);

            SendNotificationJob::dispatch($log->id)->afterCommit();

            $results[$channelKey] = $log->fresh() ?? $log;
        }

        return $results;
    }

    /**
     * Kirim notifikasi massal ke seluruh pengguna dengan peran tertentu.
     */
    public function sendToRoles(array $roles, string $subject, string $message, ?Agreement $agreement = null, array $onlyChannels = [], bool $sync = false): int
    {
        $users = User::active()->whereIn('role', $roles)->get();
        $count = 0;

        foreach ($users as $user) {
            $this->send($user, $subject, $message, $agreement, $onlyChannels, $sync);
            $count++;
        }

        return $count;
    }

    /**
     * Eksekusi pengiriman dari antrean berdasarkan ID NotificationLog.
     */
    public function deliverLogById(int $notificationLogId): bool
    {
        $log = NotificationLog::with(['user', 'agreement'])->find($notificationLogId);
        if (! $log) {
            return false;
        }

        return $this->deliverLog($log);
    }

    /**
     * Kirim ulang (resend) notifikasi yang gagal.
     */
    public function resend(NotificationLog $log): bool
    {
        return $this->deliverLog($log);
    }

    protected function deliverLog(NotificationLog $log): bool
    {
        $user = $log->user;
        if (! $user) {
            $log->update([
                'status' => 'failed',
                'error_message' => 'Pengguna penerima notifikasi sudah tidak ditemukan.',
            ]);
            return false;
        }

        $adapter = $this->channels[$log->channel] ?? null;
        if (! $adapter) {
            $log->update([
                'status' => 'failed',
                'error_message' => "Adapter kanal '{$log->channel}' tidak tersedia.",
            ]);
            return false;
        }

        $res = $this->executeAdapterSafely($adapter, $user, $log->subject, $log->message, $log->agreement);

        $log->update([
            'recipient' => $res['recipient'] ?? $log->recipient,
            'status' => $res['status'],
            'error_message' => $res['error_message'],
            'sent_at' => $res['status'] === 'sent' ? now() : null,
        ]);

        return $res['status'] === 'sent';
    }

    protected function executeAdapterSafely(NotificationChannelInterface $adapter, User $user, string $subject, string $message, ?Agreement $agreement): array
    {
        try {
            return $adapter->send($user, $subject, $message, $agreement);
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'recipient' => $user->email ?: $user->name,
                'error_message' => $e->getMessage(),
            ];
        }
    }
}
