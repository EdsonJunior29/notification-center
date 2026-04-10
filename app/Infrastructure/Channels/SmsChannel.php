<?php

namespace App\Infrastructure\Channels;

use App\Domain\Notification\Notification;
use App\Domain\Ports\NotificationChannelPort;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


// Adapter: implementa o port usando HTTP genérico para SMS
// SOLID → S: só sabe enviar SMS
// Sem dependência de Twilio/Vonage — usa HTTP puro
// Para trocar de provedor, só muda as configs no .env
class SmsChannel implements NotificationChannelPort
{
    public function send(Notification $notification): bool
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer' . config('notifications.channels.sms.api_key'),
                'Content-Type'  => 'application/json',
            ])->post(config('notifications.channels.sms.api_url'), [
                'from'    => config('notifications.channels.sms.from'),
                'to'      => $notification->getRecipient(),
                'message' => $notification->getMessage(),
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('SmsChannel falhou', [
                'notification_id' => $notification->getId(),
                'error'           => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function isAvailable(): bool
    {
        return !empty(config('notifications.channels.sms.api_url'))
            && !empty(config('notifications.channels.sms.api_key'));
    }
}
