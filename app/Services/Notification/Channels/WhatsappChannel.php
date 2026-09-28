<?php

namespace App\Services\Notification\Channels;

use App\Models\Agreement;
use App\Models\User;
use App\Services\Notification\NotificationChannelInterface;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappChannel implements NotificationChannelInterface
{
    public function send(User $user, string $subject, string $message, ?Agreement $agreement = null): array
    {
        $phone = $user->phone_wa;
        if (empty($phone)) {
            return [
                'status' => 'failed',
                'recipient' => '(Nomor WhatsApp Belum Diisi)',
                'error_message' => 'Nomor WhatsApp pengguna belum dikonfigurasi pada profil akun.',
            ];
        }

        // Format nomor HP ke 62...
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }

        $formattedText = "*[SI TALA — RSUD Sidawangi]*\n*{$subject}*\n\n{$message}\n\n_Pesan otomatis dikirim oleh SI TALA RSUD Sidawangi._";

        $waToken = env('WHATSAPP_API_TOKEN');
        $waEndpoint = env('WHATSAPP_API_ENDPOINT', 'https://api.fonnte.com/send');

        if (!empty($waToken)) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => $waToken,
                ])->timeout(5)->post($waEndpoint, [
                    'target' => $cleanPhone,
                    'message' => $formattedText,
                ]);

                if ($response->successful()) {
                    return [
                        'status' => 'sent',
                        'recipient' => "WhatsApp: {$cleanPhone}",
                        'error_message' => null,
                    ];
                }

                return [
                    'status' => 'failed',
                    'recipient' => "WhatsApp: {$cleanPhone}",
                    'error_message' => 'WA Gateway Error: ' . $response->body(),
                ];
            } catch (Exception $e) {
                return [
                    'status' => 'failed',
                    'recipient' => "WhatsApp: {$cleanPhone}",
                    'error_message' => $e->getMessage(),
                ];
            }
        }

        // Mode simulasi aman (local / sandbox / testing)
        Log::info("WhatsApp notification simulated for phone {$cleanPhone}: {$subject}");

        return [
            'status' => 'sent',
            'recipient' => "WhatsApp: {$cleanPhone}",
            'error_message' => null,
        ];
    }
}
