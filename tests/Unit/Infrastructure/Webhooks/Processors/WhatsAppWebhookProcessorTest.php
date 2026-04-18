<?php

use App\Domain\Webhook\DeliveryStatus;
use App\Infrastructure\Webhooks\Processors\WhatsAppWebhookProcessor;

// Helper — monta o payload aninhado que o WhatsApp envia
function makeWhatsAppPayload(string $status = 'delivered', array $overrides = []): array
{
    return [
        'entry' => [[
            'changes' => [[
                'value' => [
                    'statuses' => [[
                        'id'           => $overrides['id']           ?? 'notif-uuid-123',
                        'status'       => $status,
                        'timestamp'    => $overrides['timestamp']    ?? '1713441600',
                        'recipient_id' => $overrides['recipient_id'] ?? '+5511999999999',
                    ]],
                ],
            ]],
        ]],
    ];
}

// Helper — gera o header x-hub-signature-256 correto para um payload
function makeWhatsAppSignature(array $payload, string $secret): string
{
    return 'sha256=' . hash_hmac('sha256', json_encode($payload), $secret);
}

describe('WhatsAppWebhookProcessor', function () {

    describe('validate()', function () {

        /**
         * O WhatsApp assina o payload com HMAC-SHA256 usando o webhook_secret.
         * Calculamos a assinatura esperada do mesmo jeito que o processor faz
         * para simular um request legítimo.
         */
        it('retorna true quando a assinatura HMAC é válida', function () {
            $secret  = 'meu_webhook_secret';
            $payload = makeWhatsAppPayload();

            config(['notifications.channels.whatsapp.webhook_secret' => $secret]);

            $processor = new WhatsAppWebhookProcessor();
            $result    = $processor->validate($payload, [
                'x-hub-signature-256' => makeWhatsAppSignature($payload, $secret),
            ]);

            expect($result)->toBeTrue();
        });

        it('retorna false quando a assinatura está errada', function () {
            config(['notifications.channels.whatsapp.webhook_secret' => 'secret_correto']);

            $processor = new WhatsAppWebhookProcessor();
            $result    = $processor->validate(makeWhatsAppPayload(), [
                'x-hub-signature-256' => 'sha256=assinatura_invalida',
            ]);

            expect($result)->toBeFalse();
        });

        it('retorna false quando o header de assinatura está ausente', function () {
            config(['notifications.channels.whatsapp.webhook_secret' => 'secret']);

            $processor = new WhatsAppWebhookProcessor();
            $result    = $processor->validate(makeWhatsAppPayload(), []);

            expect($result)->toBeFalse();
        });
    });

    describe('process()', function () {

        it('extrai o notification_id corretamente', function () {
            $payload   = makeWhatsAppPayload('delivered', ['id' => 'meu-uuid-456']);
            $processor = new WhatsAppWebhookProcessor();

            $event = $processor->process($payload);

            expect($event->notificationId)->toBe('meu-uuid-456');
        });

        it('define channel como "whatsapp"', function () {
            $processor = new WhatsAppWebhookProcessor();
            $event     = $processor->process(makeWhatsAppPayload());

            expect($event->channel)->toBe('whatsapp');
        });

        it('extrai o recipient corretamente', function () {
            $payload   = makeWhatsAppPayload('delivered', ['recipient_id' => '+5521977776666']);
            $processor = new WhatsAppWebhookProcessor();

            $event = $processor->process($payload);

            expect($event->recipient)->toBe('+5521977776666');
        });

        /**
         * Testamos o mapeamento de cada status do WhatsApp para o DeliveryStatus do domínio.
         * Isso garante que nenhum status fique sem mapeamento.
         */
        it('mapeia status "sent" para DeliveryStatus::Sent', function () {
            $processor = new WhatsAppWebhookProcessor();
            $event     = $processor->process(makeWhatsAppPayload('sent'));

            expect($event->status)->toBe(DeliveryStatus::Sent);
        });

        it('mapeia status "delivered" para DeliveryStatus::Delivered', function () {
            $processor = new WhatsAppWebhookProcessor();
            $event     = $processor->process(makeWhatsAppPayload('delivered'));

            expect($event->status)->toBe(DeliveryStatus::Delivered);
        });

        it('mapeia status "read" para DeliveryStatus::Read', function () {
            $processor = new WhatsAppWebhookProcessor();
            $event     = $processor->process(makeWhatsAppPayload('read'));

            expect($event->status)->toBe(DeliveryStatus::Read);
        });

        it('mapeia status "failed" para DeliveryStatus::Failed', function () {
            $processor = new WhatsAppWebhookProcessor();
            $event     = $processor->process(makeWhatsAppPayload('failed'));

            expect($event->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia status desconhecido para DeliveryStatus::Unknown', function () {
            $processor = new WhatsAppWebhookProcessor();
            $event     = $processor->process(makeWhatsAppPayload('deleted'));

            expect($event->status)->toBe(DeliveryStatus::Unknown);
        });
    });

    describe('supportsVerification()', function () {

        it('retorna true pois WhatsApp exige verificação via GET', function () {
            expect((new WhatsAppWebhookProcessor())->supportsVerification())->toBeTrue();
        });
    });

    describe('verify()', function () {

        it('retorna o challenge quando mode e token são válidos', function () {
            config(['notifications.channels.whatsapp.verify_token' => 'meu_token_secreto']);

            $processor = new WhatsAppWebhookProcessor();
            $result    = $processor->verify([
                'hub_mode'          => 'subscribe',
                'hub_verify_token'  => 'meu_token_secreto',
                'hub_challenge'     => 'challenge_abc123',
            ]);

            expect($result)->toBe('challenge_abc123');
        });

        it('retorna false quando o token está errado', function () {
            config(['notifications.channels.whatsapp.verify_token' => 'token_correto']);

            $processor = new WhatsAppWebhookProcessor();
            $result    = $processor->verify([
                'hub_mode'         => 'subscribe',
                'hub_verify_token' => 'token_errado',
                'hub_challenge'    => 'challenge_abc123',
            ]);

            expect($result)->toBeFalse();
        });

        it('retorna false quando o mode não é "subscribe"', function () {
            config(['notifications.channels.whatsapp.verify_token' => 'token_correto']);

            $processor = new WhatsAppWebhookProcessor();
            $result    = $processor->verify([
                'hub_mode'         => 'unsubscribe',
                'hub_verify_token' => 'token_correto',
                'hub_challenge'    => 'challenge_abc123',
            ]);

            expect($result)->toBeFalse();
        });

        it('retorna false quando os parâmetros estão ausentes', function () {
            $processor = new WhatsAppWebhookProcessor();
            $result    = $processor->verify([]);

            expect($result)->toBeFalse();
        });
    });
});
