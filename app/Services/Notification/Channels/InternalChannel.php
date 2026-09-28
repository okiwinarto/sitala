<?php

namespace App\Services\Notification\Channels;

use App\Models\Agreement;
use App\Models\User;
use App\Services\Notification\NotificationChannelInterface;

class InternalChannel implements NotificationChannelInterface
{
    public function send(User $user, string $subject, string $message, ?Agreement $agreement = null): array
    {
        return [
            'status' => 'sent',
            'recipient' => $user->name . ' (' . $user->email . ')',
            'error_message' => null,
        ];
    }
}
