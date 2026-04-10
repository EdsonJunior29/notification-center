<?php

namespace App\Infrastructure\Channels;

use App\Domain\Notification\Notification;
use App\Domain\Ports\NotificationChannelPort;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Adapter: implementa o port usando webhook do MS Teams
// SOLID → S: só sabe enviar para o MS Teams
// Usa o formato MessageCard do Teams

class MsTeamsChannel implements NotificationChannelPort
{
    public function send(Notification $notification): bool
    {
        try {
            $response = Http::post(
                config('notifications.channels.msteams.webhook_url'),
                [
                    '@type' => 'MessageCard',
                    '@context' => 'http://schema.org/extensions',
                    'summary' => $notification->getMessage(),
                    'themeColor' => '0076D7',
                    'sections' => [[
                        'activityTitle' => $notification->getRecipient(),
                        'activityText' => $notification->getMessage()
                    ]],
                ]
            );

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('MsTeamsChannel falhou', [
                'notification_id' => $notification->getId(),
                'error'           => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function isAvailable(): bool
    {
        return !empty(config('notifications.channels.msteams.webhook_url'));
    }
}
