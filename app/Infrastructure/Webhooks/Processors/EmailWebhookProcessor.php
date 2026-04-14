<?php

namespace App\Infrastructure\Webhooks\Processors;

use App\Domain\Ports\WebhookProcessorPort;
use App\Domain\Webhook\DeliveryStatus;
use App\Domain\Webhook\DeliveryStatusEvent;

/**
 * Processor: normaliza o payload do Email para DeliveryStatusEvent
 *
 * Provedores como SendGrid, Mailgun, Postmark enviam webhooks
 * São os mais ricos em eventos:
 * delivered, open, click, bounce, spam_report, unsubscribe
 *
 * Este processor segue o formato do SendGrid (mais comum)
 * Para Mailgun ou Postmark: estenda e sobrescreva process()
 *
 * Particularidade: SendGrid envia um ARRAY de eventos por request
 * (pode vir vários eventos em uma única chamada)
 *
 * Autenticação: ECDSA signature nos headers
 */
class EmailWebhookProcessor implements WebhookProcessorPort
{
    public function validate(array $payload, array $headers): bool
    {
        $signature = $headers['x-twilio-email-event-webhook-signature'] ?? '';
        $timestamp = $headers['x-twilio-email-event-webhook-timestamp'] ?? '';

        // Se não tiver assinatura, aceita (desenvolvimento)
        // Em produção: sempre validar a assinatura ECDSA
        if (empty($signature) || empty($timestamp)) {
            return true;
        }

        return $this->verifyEcdsaSignature(
            $timestamp . json_encode($payload),
            $signature,
            config('notifications.channels.email.webhook_public_key')
        );
    }

    public function process(array $payload): DeliveryStatusEvent
    {
        // SendGrid envia array de eventos — processa o primeiro
        $event = is_array($payload[0] ?? null) ? $payload[0] : $payload;

        return new DeliveryStatusEvent(
            notificationId: $event['notification_id']
                            ?? $event['sg_message_id']
                            ?? 'unknown',
            externalId:     $event['sg_message_id'] ?? 'unknown',
            status:         $this->normalizeStatus($event['event'] ?? 'unknown'),
            channel:        'email',
            occurredAt:     isset($event['timestamp'])
                                ? new \DateTimeImmutable('@' . $event['timestamp'])
                                : new \DateTimeImmutable(),
            recipient:      $event['email'] ?? null,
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
     * SendGrid: delivered, open, click, bounce, spam_report, unsubscribe, deferred
     * Normaliza para o padrão do domínio (DeliveryStatus enum)
     */
    private function normalizeStatus(string $event): DeliveryStatus
    {
        return match($event) {
            'delivered'                       => DeliveryStatus::Delivered,
            'open'                            => DeliveryStatus::Read,
            'processed', 'sent'               => DeliveryStatus::Sent,
            'bounce', 'dropped',
            'spam_report', 'deferred'         => DeliveryStatus::Failed,
            default                           => DeliveryStatus::Unknown,
        };
    }

    private function verifyEcdsaSignature(
        string $payload,
        string $signature,
        string $publicKey
    ): bool {
        $key = openssl_pkey_get_public($publicKey);
        return openssl_verify(
            hash('sha256', $payload, true),
            base64_decode($signature),
            $key,
            OPENSSL_ALGO_SHA256
        ) === 1;
    }
}
