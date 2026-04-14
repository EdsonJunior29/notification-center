<?php

namespace App\Infrastructure\Webhooks\Processors;

use App\Domain\Ports\WebhookProcessorPort;
use App\Domain\Webhook\DeliveryStatus;
use App\Domain\Webhook\DeliveryStatusEvent;

/**
 * Processor: normaliza o payload do Slack para DeliveryStatusEvent
 *
 * Slack Events API envia webhooks para eventos do workspace
 * Não tem status granular de "lido" — só confirmação de entrega ao servidor
 *
 * Particularidade importante: Slack faz challenge via POST (não GET)
 * Ao registrar a URL, envia {"type": "url_verification", "challenge": "..."}
 * Você precisa retornar o challenge em até 3 segundos
 *
 * Autenticação: HMAC-SHA256 com timestamp no header X-Slack-Signature
 * O timestamp evita replay attacks — rejeita requests com mais de 5 minutos
 */
class SlackWebhookProcessor implements WebhookProcessorPort
{
    public function validate(array $payload, array $headers): bool
    {
        $signature = $headers['x-slack-signature']          ?? '';
        $timestamp = $headers['x-slack-request-timestamp']  ?? '';

        // Proteção contra replay attack — rejeita se mais de 5 minutos
        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $baseString = "v0:{$timestamp}:" . json_encode($payload);
        $expected   = 'v0=' . hash_hmac(
            'sha256',
            $baseString,
            config('notifications.channels.slack.signing_secret')
        );

        return hash_equals($expected, $signature);
    }

    public function process(array $payload): DeliveryStatusEvent
    {
        // Slack challenge — verificação da URL via POST
        if (($payload['type'] ?? '') === 'url_verification') {
            return new DeliveryStatusEvent(
                notificationId: 'verification',
                externalId:     'verification',
                status:         DeliveryStatus::Unknown,
                channel:        'slack',
                occurredAt:     new \DateTimeImmutable(),
                raw:            $payload,
            );
        }

        $event = $payload['event'] ?? [];

        return new DeliveryStatusEvent(
            notificationId: $event['client_msg_id'] ?? $event['ts'] ?? 'unknown',
            externalId:     $event['ts']            ?? 'unknown',
            status:         DeliveryStatus::Delivered,
            channel:        'slack',
            occurredAt:     isset($event['ts'])
                                ? new \DateTimeImmutable('@' . (int) $event['ts'])
                                : new \DateTimeImmutable(),
            recipient:      $event['channel'] ?? null,
            raw:            $payload,
        );
    }

    public function supportsVerification(): bool
    {
        // Slack faz challenge via POST — diferente do WhatsApp que usa GET
        return true;
    }

    /**
     * Slack faz challenge via POST no body
     * O controller precisa retornar o challenge antes de processar o evento
     */
    public function verify(array $queryParams): string|false
    {
        return $queryParams['challenge'] ?? false;
    }
}
