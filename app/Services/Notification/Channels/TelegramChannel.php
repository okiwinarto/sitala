<?php

namespace App\Services\Notification\Channels;

use App\Models\Agreement;
use App\Models\User;
use App\Services\Notification\NotificationChannelInterface;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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

        $botToken = env('TELEGRAM_BOT_TOKEN');
        $text = "🔔 *SI TALA — RSUD Sidawangi*\n*{$subject}*\n\n{$message}";

        if (!empty($botToken)) {
            try {
                $response = Http::timeout(5)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'Markdown',
                ]);

                if ($response->successful()) {
                    return [
                        'status' => 'sent',
                        'recipient' => "Telegram: {$chatId}",
                        'error_message' => null,
                    ];
                }

                return [
                    'status' => 'failed',
                    'recipient' => "Telegram: {$chatId}",
                    'error_message' => 'Telegram API Error: ' . $response->body(),
                ];
            } catch (Exception $e) {
                return [
                    'status' => 'failed',
                    'recipient' => "Telegram: {$chatId}",
                    'error_message' => $e->getMessage(),
                ];
            }
        }

        // Mode simulasi aman (local / sandbox / test)
        Log::info("Telegram notification simulated for chat {$chatId}: {$subject}");

        return [
            'status' => 'sent',
            'recipient' => "Telegram: {$chatId}",
            'error_message' => null,
        ];
    }
}
