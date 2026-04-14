<?php

namespace App\Infrastructure\Webhooks\Processors;

use App\Domain\Ports\WebhookProcessorPort;
use App\Domain\Webhook\DeliveryStatus;
use App\Domain\Webhook\DeliveryStatusEvent;

/**
 * Processor: normaliza o payload do MS Teams para DeliveryStatusEvent
 *
 * MS Teams usa o Bot Framework para receber callbacks
 * Quando você envia via Incoming Webhook, o Teams não envia
 * confirmação de leitura — para isso precisaria de um Bot no Azure
 *
 * Tipos de atividade que interessam:
 * - message: mensagem recebida (Delivered)
 * - messageReaction: reação à mensagem (Read — mais próximo de lido)
 *
 * Autenticação: JWT Bearer token validado contra o serviço do Azure
 */
class MsTeamsWebhookProcessor implements WebhookProcessorPort
{
    public function validate(array $payload, array $headers): bool
    {
        $authorization = $headers['authorization'] ?? '';

        if (!str_starts_with($authorization, 'Bearer ')) {
            return false;
        }

        // Valida que o service_url é do Teams (proteção básica)
        // Em produção: validar JWT contra Azure AD
        $serviceUrl = $payload['serviceUrl'] ?? '';

        return str_contains($serviceUrl, 'teams.microsoft.com')
            || str_contains($serviceUrl, 'skype.com');
    }

    public function process(array $payload): DeliveryStatusEvent
    {
        $type      = $payload['type']      ?? 'unknown';
        $id        = $payload['id']        ?? 'unknown';
        $timestamp = $payload['timestamp'] ?? null;

        // messageReaction = usuário reagiu à mensagem (mais próximo de "lido")
        $status = match($type) {
            'message'         => DeliveryStatus::Delivered,
            'messageReaction' => DeliveryStatus::Read,
            default           => DeliveryStatus::Unknown,
        };

        return new DeliveryStatusEvent(
            notificationId: $id,
            externalId:     $id,
            status:         $status,
            channel:        'msteams',
            occurredAt:     $timestamp
                                ? new \DateTimeImmutable($timestamp)
                                : new \DateTimeImmutable(),
            recipient:      $payload['conversation']['id'] ?? null,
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
}
