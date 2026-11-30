<?php

namespace App\Services\Notification\Channels;

use App\Http\Controllers\SettingController;
use App\Models\Agreement;
use App\Models\User;
use App\Services\Notification\NotificationChannelInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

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

        $formattedText = "*[SI TALA — RSD Sidawangi]*\n*{$subject}*\n\n{$message}\n\n_Pesan otomatis dikirim oleh SI TALA RSD Sidawangi._";

        $dbToken = $this->resolveStoredSecret(\App\Models\Setting::get('whatsapp_api_token'));
        if (!empty($dbToken) && str_starts_with($dbToken, 'http')) {
            $dbToken = null; // Abaikan jika ter-paste URL di kolom token
        }

        $waToken = $dbToken ?: config('services.whatsapp.api_token');

        $dbEndpoint = \App\Models\Setting::get('whatsapp_gateway_url');
        $waEndpoint = (!empty($dbEndpoint) && str_starts_with($dbEndpoint, 'https://'))
            ? $dbEndpoint
            : config('services.whatsapp.gateway_url', 'https://api.fonnte.com/send');

        if (!empty($waToken)) {
            if (! SettingController::isSafeExternalHttpsUrl((string) $waEndpoint)) {
                return [
                    'status' => 'failed',
                    'recipient' => "WhatsApp: {$cleanPhone}",
                    'error_message' => 'WA Gateway URL ditolak karena tidak memenuhi validasi HTTPS eksternal yang aman.',
                ];
            }

            try {
                $response = Http::withHeaders([
                    'Authorization' => $waToken,
                ])->timeout(10)->post($waEndpoint, [
                    'target' => $cleanPhone,
                    'message' => $formattedText,
                ]);

                $data = $response->json();

                if ($response->successful() && ($data['status'] ?? true) !== false) {
                    return [
                        'status' => 'sent',
                        'recipient' => "WhatsApp: {$cleanPhone}",
                        'error_message' => null,
                    ];
                }

                $errorReason = $data['reason'] ?? $data['message'] ?? ('HTTP ' . $response->status());

                return [
                    'status' => 'failed',
                    'recipient' => "WhatsApp: {$cleanPhone}",
                    'error_message' => 'WA Gateway Error: ' . $errorReason,
                ];
            } catch (Throwable $e) {
                return [
                    'status' => 'failed',
                    'recipient' => "WhatsApp: {$cleanPhone}",
                    'error_message' => $e->getMessage(),
                ];
            }
        }

        if (! app()->environment(['local', 'testing'])) {
            return [
                'status' => 'failed',
                'recipient' => "WhatsApp: {$cleanPhone}",
                'error_message' => 'Token API WhatsApp Gateway belum dikonfigurasi pada lingkungan produksi.',
            ];
        }

        // Mode simulasi aman (hanya local / testing)
        Log::info("WhatsApp notification simulated for phone {$cleanPhone}: {$subject}");

        return [
            'status' => 'sent',
            'recipient' => "WhatsApp: {$cleanPhone}",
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
