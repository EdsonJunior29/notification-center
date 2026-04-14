<?php

namespace App\Infrastructure\Webhooks\Processors;

use App\Domain\Ports\WebhookProcessorPort;
use App\Domain\Webhook\DeliveryStatus;
use App\Domain\Webhook\DeliveryStatusEvent;

/**
 * Processor: normaliza o payload do Telegram para DeliveryStatusEvent
 *
 * Telegram funciona diferente dos outros canais:
 * - Não envia status de "lido" — apenas confirma que a mensagem chegou ao servidor
 * - Para saber se foi lida, precisaria receber uma resposta do usuário
 *
 * Autenticação: token secreto no header X-Telegram-Bot-Api-Secret-Token
 * Verificação: não precisa de GET — registro via setWebhook na API do Telegram
 */
class TelegramWebhookProcessor implements WebhookProcessorPort
{
    public function validate(array $payload, array $headers): bool
    {
        $token    = $headers['x-telegram-bot-api-secret-token'] ?? '';
        $expected = config('notifications.channels.telegram.webhook_secret');

        return hash_equals($expected, $token);
    }

    public function process(array $payload): DeliveryStatusEvent
    {
        // Telegram envia updates — cada update tem um update_id único
        $message = $payload['message']
            ?? $payload['edited_message']
            ?? $payload['callback_query']['message']
            ?? null;

        if (!$message) {
            return new DeliveryStatusEvent(
                notificationId: (string) ($payload['update_id'] ?? 'unknown'),
                externalId:     (string) ($payload['update_id'] ?? 'unknown'),
                status:         DeliveryStatus::Unknown,
                channel:        'telegram',
                occurredAt:     new \DateTimeImmutable(),
                raw:            $payload,
            );
        }

        // Telegram não tem status granular — chegou ao servidor = Delivered
        return new DeliveryStatusEvent(
            notificationId: (string) $message['message_id'],
            externalId:     (string) $message['message_id'],
            status:         DeliveryStatus::Delivered,
            channel:        'telegram',
            occurredAt:     new \DateTimeImmutable('@' . $message['date']),
            recipient:      (string) ($message['chat']['id'] ?? null),
            raw:            $payload,
        );
    }

    public function supportsVerification(): bool
    {
        // Telegram não precisa de verificação GET
        // O registro é feito via POST na API: setWebhook
        return false;
    }

    public function verify(array $queryParams): string|false
    {
        return false;
    }
}
