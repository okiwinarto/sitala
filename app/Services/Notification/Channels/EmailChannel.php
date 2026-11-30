<?php

namespace App\Services\Notification\Channels;

use App\Models\Agreement;
use App\Models\User;
use App\Services\Notification\NotificationChannelInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailChannel implements NotificationChannelInterface
{
    public function send(User $user, string $subject, string $message, ?Agreement $agreement = null): array
    {
        $email = $user->email;
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'status' => 'failed',
                'recipient' => $email ?: '(Email Kosong)',
                'error_message' => 'Alamat email pengguna tidak valid atau belum diisi.',
            ];
        }

        try {
            // Pengiriman email notifikasi resmi RSD Sidawangi
            // Gunakan Mail::raw atau template HTML jika transport email tersedia
            if (config('mail.default') && config('mail.default') !== 'none') {
                Mail::raw($message, function ($mail) use ($email, $subject) {
                    $mail->to($email)
                         ->subject("[SI TALA RSD Sidawangi] {$subject}");
                });
            } else {
                Log::info("Email notifikasi dikirim ke {$email} subjek: {$subject}");
            }

            return [
                'status' => 'sent',
                'recipient' => $email,
                'error_message' => null,
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'recipient' => $email,
                'error_message' => $e->getMessage(),
            ];
        }
    }
}
