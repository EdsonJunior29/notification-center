<?php

namespace App\Infrastructure\Webhooks\Processors;

use App\Domain\Ports\WebhookProcessorPort;
use App\Domain\Webhook\DeliveryStatus;
use App\Domain\Webhook\DeliveryStatusEvent;

/**
 * Processor: normaliza o payload do WhatsApp para DeliveryStatusEvent
 *
 * WhatsApp (Meta Business API) envia webhooks para:
 * - Confirmação de envio (sent)
 * - Entrega ao dispositivo (delivered)
 * - Leitura pelo usuário (read)
 * - Falhas de entrega (failed)
 *
 * Autenticação: HMAC-SHA256 no header x-hub-signature-256
 * Verificação inicial: GET com hub.challenge que precisa ser retornado
 */
class WhatsAppWebhookProcessor implements WebhookProcessorPort
{
    public function validate(array $payload, array $headers): bool
    {
        $signature = $headers['x-hub-signature-256'] ?? '';

        $expected = 'sha256='. hash_hmac(
            'sha256',
            json_encode($payload),
            config('notifications.channels.whatsapp.webhook_secret')
        );

        return hash_equals($expected, $signature);
    }

    public function process(array $payload): DeliveryStatusEvent
    {
        // Payload do WhatsApp é profundamente aninhado
        // entry[0].changes[0].value.statuses[0]
        $status = $payload['entry'][0]['changes'][0]['value']['statuses'][0];

        return new DeliveryStatusEvent(
            notificationId: $status['id'],
            externalId:     $status['id'],
            status:         $this->normalizeStatus($status['status']),
            channel:        'whatsapp',
            occurredAt:     new \DateTimeImmutable('@' . $status['timestamp']),
            recipient:      $status['recipient_id'] ?? null,
            raw:            $payload,
        );
    }

    public function supportsVerification(): bool
    {
        return true;
    }

    /**
     * WhatsApp faz GET para confirmar que a URL é válida
     * Retorna o hub.challenge se o token for válido
     */
    public function verify(array $queryParams): string|false
    {
        $mode      = $queryParams['hub_mode']          ?? '';
        $token     = $queryParams['hub_verify_token']  ?? '';
        $challenge = $queryParams['hub_challenge']     ?? '';

        $configuredToken = config('notifications.channels.whatsapp.verify_token');

        if ($mode === 'subscribe' && $token === $configuredToken) {
            return $challenge;
        }

        return false;
    }

    /**
     * WhatsApp: sent | delivered | read | failed | deleted
     * Normaliza para o padrão do domínio (DeliveryStatus enum)
     */
    private function normalizeStatus(string $status): DeliveryStatus
    {
        return match($status) {
            'sent'      => DeliveryStatus::Sent,
            'delivered' => DeliveryStatus::Delivered,
            'read'      => DeliveryStatus::Read,
            'failed'    => DeliveryStatus::Failed,
            default     => DeliveryStatus::Unknown,
        };
    }
}
