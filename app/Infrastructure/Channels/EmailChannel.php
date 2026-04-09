<?php

namespace App\Infrastructure\Channels;

use App\Domain\Notification\Notification;
use App\Domain\Ports\NotificationChannelPort;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailChannel implements NotificationChannelPort
{
    public function send(Notification $notification): bool
    {
        try {
            $metadata = $notification->metadata();

            Mail::raw($notification->getMessage(), function ($mail) use ($notification, $metadata) {
                $mail->to($notification->getRecipient())
                     ->subject($metadata['subject'] ?? 'Nova notificação');
            });

            return true;
        } catch (Exception $e) {
            Log::error('EmailChannel falhou', [
                'notification_id' => $notification->getId(),
                'recipient' => $notification->getRecipient(),
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }

    public function isAvailable(): bool
    {
        return !empty(config('mail.mailers.smtp.host'));
    }
}
