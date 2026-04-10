<?php

namespace App\Infrastructure\Channels;

use App\Domain\Notification\Notification;
use App\Domain\Ports\NotificationChannelPort;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SlackChannel implements NotificationChannelPort
{
    public function send(Notification $notification): bool
    {
        try {
            $response = Http::post(
                config('notification.channels.slack.webhook_url'),
                [
                    'channel' => $notification->getRecipient(),
                    'text' => $notification->getMessage(),
                    'username' => 'Notification Center',
                ]
            );

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('SlackChannel falhou', [
                'notification_id' => $notification->getId(),
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }

    public function isAvailable(): bool
    {
        return !empty(config('notification.channels.slack.webhook_url'));
    }
}