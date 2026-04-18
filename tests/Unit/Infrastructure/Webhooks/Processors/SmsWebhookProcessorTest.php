<?php

use App\Domain\Webhook\DeliveryStatus;
use App\Infrastructure\Webhooks\Processors\SmsWebhookProcessor;

function makeSmsPayload(string $status = 'delivered', array $overrides = []): array
{
    return [
        'message_id' => $overrides['message_id'] ?? 'sms-msg-123',
        'status'     => $status,
        'to'         => $overrides['to']         ?? '+5511999999999',
        'timestamp'  => $overrides['timestamp']  ?? 1713441600,
    ];
}

describe('SmsWebhookProcessor', function () {

    describe('validate()', function () {

        /**
         * SMS usa autenticação simples por API key no header X-Api-Key.
         * Mais simples que HMAC — mas ainda protege contra requests não autorizados.
         */
        it('retorna true quando a API key é válida', function () {
            config(['notifications.channels.sms.webhook_api_key' => 'chave-secreta-sms']);

            $processor = new SmsWebhookProcessor();
            $result    = $processor->validate(
                makeSmsPayload(),
                ['x-api-key' => 'chave-secreta-sms']
            );

            expect($result)->toBeTrue();
        });

        it('retorna false quando a API key está errada', function () {
            config(['notifications.channels.sms.webhook_api_key' => 'chave-correta']);

            $processor = new SmsWebhookProcessor();
            $result    = $processor->validate(
                makeSmsPayload(),
                ['x-api-key' => 'chave-errada']
            );

            expect($result)->toBeFalse();
        });

        it('retorna false quando o header está ausente', function () {
            config(['notifications.channels.sms.webhook_api_key' => 'chave-correta']);

            $processor = new SmsWebhookProcessor();
            $result    = $processor->validate(makeSmsPayload(), []);

            expect($result)->toBeFalse();
        });
    });

    describe('process()', function () {

        it('extrai o message_id como notificationId e externalId', function () {
            $processor = new SmsWebhookProcessor();
            $event     = $processor->process(makeSmsPayload('delivered', ['message_id' => 'sms-xyz-789']));

            expect($event->notificationId)->toBe('sms-xyz-789')
                ->and($event->externalId)->toBe('sms-xyz-789');
        });

        it('define channel como "sms"', function () {
            $processor = new SmsWebhookProcessor();
            $event     = $processor->process(makeSmsPayload());

            expect($event->channel)->toBe('sms');
        });

        it('extrai o recipient do campo "to"', function () {
            $processor = new SmsWebhookProcessor();
            $event     = $processor->process(makeSmsPayload('delivered', ['to' => '+5521966665555']));

            expect($event->recipient)->toBe('+5521966665555');
        });

        /**
         * Cada provedor de SMS usa termos diferentes.
         * Testamos todos os mapeamentos para garantir que nenhum status
         * fique sem normalização correta.
         */
        it('mapeia "delivered" para DeliveryStatus::Delivered', function () {
            $processor = new SmsWebhookProcessor();
            expect($processor->process(makeSmsPayload('delivered'))->status)->toBe(DeliveryStatus::Delivered);
        });

        it('mapeia "sent" para DeliveryStatus::Sent', function () {
            $processor = new SmsWebhookProcessor();
            expect($processor->process(makeSmsPayload('sent'))->status)->toBe(DeliveryStatus::Sent);
        });

        it('mapeia "accepted" para DeliveryStatus::Sent', function () {
            $processor = new SmsWebhookProcessor();
            expect($processor->process(makeSmsPayload('accepted'))->status)->toBe(DeliveryStatus::Sent);
        });

        it('mapeia "undelivered" para DeliveryStatus::Failed', function () {
            $processor = new SmsWebhookProcessor();
            expect($processor->process(makeSmsPayload('undelivered'))->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia "rejected" para DeliveryStatus::Failed', function () {
            $processor = new SmsWebhookProcessor();
            expect($processor->process(makeSmsPayload('rejected'))->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia "expired" para DeliveryStatus::Failed', function () {
            $processor = new SmsWebhookProcessor();
            expect($processor->process(makeSmsPayload('expired'))->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia "failed" para DeliveryStatus::Failed', function () {
            $processor = new SmsWebhookProcessor();
            expect($processor->process(makeSmsPayload('failed'))->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia status desconhecido para DeliveryStatus::Unknown', function () {
            $processor = new SmsWebhookProcessor();
            expect($processor->process(makeSmsPayload('queued'))->status)->toBe(DeliveryStatus::Unknown);
        });
    });

    describe('supportsVerification()', function () {

        it('retorna false pois SMS não exige verificação de URL', function () {
            expect((new SmsWebhookProcessor())->supportsVerification())->toBeFalse();
        });
    });

    describe('verify()', function () {

        it('sempre retorna false', function () {
            expect((new SmsWebhookProcessor())->verify(['qualquer' => 'param']))->toBeFalse();
        });
    });
});
