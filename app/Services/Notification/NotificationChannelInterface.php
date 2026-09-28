<?php

namespace App\Services\Notification;

use App\Models\Agreement;
use App\Models\User;

interface NotificationChannelInterface
{
    /**
     * Mengirim notifikasi ke pengguna tertentu melalui kanal spesifik.
     *
     * @return array [
     *     'status' => 'sent'|'failed',
     *     'recipient' => string,
     *     'error_message' => ?string,
     * ]
     */
    public function send(User $user, string $subject, string $message, ?Agreement $agreement = null): array;
}
