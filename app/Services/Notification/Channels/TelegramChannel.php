<?php

namespace App\Services\Notification\Channels;

use App\Models\Agreement;
use App\Models\User;
use App\Services\Notification\NotificationChannelInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramChannel implements NotificationChannelInterface
{
    public function send(User $user, string $subject, string $message, ?Agreement $agreement = null): array
    {
        $chatId = $user->telegram_chat_id;
        if (empty($chatId)) {
            return [
                'status' => 'failed',
                'recipient' => '(Telegram Chat ID Belum Diisi)',
                'error_message' => 'Chat ID Telegram pengguna belum dikonfigurasi pada profil akun.',
            ];
        }

        $botToken = $this->resolveStoredSecret(\App\Models\Setting::get('telegram_bot_token'))
            ?: config('services.telegram.bot_token');
        $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $text = "🔔 <b>SI TALA — RSD Sidawangi</b>\n<b>{$safeSubject}</b>\n\n{$safeMessage}";

        if (!empty($botToken)) {
            try {
                $response = Http::timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                ]);

                $data = $response->json();

                if ($response->successful() && ($data['ok'] ?? false) !== false) {
                    return [
                        'status' => 'sent',
                        'recipient' => "Telegram: {$chatId}",
                        'error_message' => null,
                    ];
                }

                $errorReason = $data['description'] ?? $response->body();

                return [
                    'status' => 'failed',
                    'recipient' => "Telegram: {$chatId}",
                    'error_message' => 'Telegram API Error: ' . $errorReason,
                ];
            } catch (Throwable $e) {
                return [
                    'status' => 'failed',
                    'recipient' => "Telegram: {$chatId}",
                    'error_message' => $e->getMessage(),
                ];
            }
        }

        if (! app()->environment(['local', 'testing'])) {
            return [
                'status' => 'failed',
                'recipient' => "Telegram: {$chatId}",
                'error_message' => 'Token Bot Telegram belum dikonfigurasi pada lingkungan produksi.',
            ];
        }

        // Mode simulasi aman (hanya local / testing)
        Log::info("Telegram notification simulated for chat {$chatId}: {$subject}");

        return [
            'status' => 'sent',
            'recipient' => "Telegram: {$chatId}",
            'error_message' => null,
        ];
    }

    protected function resolveStoredSecret(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }
}
