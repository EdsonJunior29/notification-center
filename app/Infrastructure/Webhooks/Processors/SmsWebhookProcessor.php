<?php

namespace App\Infrastructure\Webhooks\Processors;

use App\Domain\Ports\WebhookProcessorPort;
use App\Domain\Webhook\DeliveryStatus;
use App\Domain\Webhook\DeliveryStatusEvent;

/**
 * Processor: normaliza o payload do SMS para DeliveryStatusEvent
 *
 * O formato do webhook depende do provedor de SMS
 * Este processor implementa um formato genérico
 *
 * Formato esperado:
 * {
 *   "message_id": "...",
 *   "status": "delivered|undelivered|failed",
 *   "to": "+5511...",
 *   "timestamp": 1234567890
 * }
 *
 * Autenticação: API key no header X-Api-Key
 */
class SmsWebhookProcessor implements WebhookProcessorPort
{
    public function validate(array $payload, array $headers): bool
    {
        $apiKey   = $headers['x-api-key'] ?? '';
        $expected = config('notifications.channels.sms.webhook_api_key');

        return hash_equals($expected, $apiKey);
    }

    public function process(array $payload): DeliveryStatusEvent
    {
        return new DeliveryStatusEvent(
            notificationId: $payload['message_id'],
            externalId:     $payload['message_id'],
            status:         $this->normalizeStatus($payload['status'] ?? 'unknown'),
            channel:        'sms',
            occurredAt:     isset($payload['timestamp'])
                                ? new \DateTimeImmutable('@' . $payload['timestamp'])
                                : new \DateTimeImmutable(),
            recipient:      $payload['to'] ?? null,
            raw:            $payload,
        );
    }

    public function supportsVerification(): bool
    {
        return false;
    }

    public function verify(array $queryParams): string|false
    {
        return false;
    }

    /**
     * Provedores de SMS usam termos diferentes para os mesmos status
     * delivered, undelivered, failed, rejected, expired
     * Normaliza para o padrão do domínio (DeliveryStatus enum)
     */
    private function normalizeStatus(string $status): DeliveryStatus
    {
        return match(strtolower($status)) {
            'delivered'                          => DeliveryStatus::Delivered,
            'sent', 'accepted'                   => DeliveryStatus::Sent,
            'undelivered', 'rejected',
            'expired', 'failed'                  => DeliveryStatus::Failed,
            default                              => DeliveryStatus::Unknown,
        };
    }
}
