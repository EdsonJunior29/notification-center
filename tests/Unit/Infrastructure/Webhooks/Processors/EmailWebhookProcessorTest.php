<?php

use App\Domain\Webhook\DeliveryStatus;
use App\Infrastructure\Webhooks\Processors\EmailWebhookProcessor;

// Helper — monta um evento SendGrid
function makeSendGridPayload(string $event = 'delivered', array $overrides = []): array
{
    return [
        'notification_id' => $overrides['notification_id'] ?? 'notif-uuid-email-123',
        'sg_message_id'   => $overrides['sg_message_id']   ?? 'sg_msg_456',
        'event'           => $event,
        'email'           => $overrides['email']           ?? 'cliente@exemplo.com',
        'timestamp'       => $overrides['timestamp']       ?? 1713441600,
    ];
}

describe('EmailWebhookProcessor', function () {

    describe('validate()', function () {

        /**
         * Em desenvolvimento, quando não há headers de assinatura,
         * o processor aceita o request. Isso facilita testes locais.
         * Em produção, a assinatura ECDSA deve sempre estar presente.
         */
        it('retorna true quando não há headers de assinatura (modo dev)', function () {
            $processor = new EmailWebhookProcessor();
            $result    = $processor->validate([makeSendGridPayload()], []);

            expect($result)->toBeTrue();
        });

        it('retorna true quando signature e timestamp estão ausentes', function () {
            $processor = new EmailWebhookProcessor();
            $result    = $processor->validate(
                [makeSendGridPayload()],
                ['x-outro-header' => 'valor']
            );

            expect($result)->toBeTrue();
        });
    });

    describe('process()', function () {

        /**
         * SendGrid envia um array de eventos — o processor deve pegar o primeiro.
         * Testamos que o array é tratado corretamente.
         */
        it('processa array de eventos pegando o primeiro', function () {
            $processor = new EmailWebhookProcessor();
            $event     = $processor->process([
                makeSendGridPayload('delivered', ['notification_id' => 'notif-001']),
                makeSendGridPayload('open',      ['notification_id' => 'notif-002']),
            ]);

            expect($event->notificationId)->toBe('notif-001');
        });

        it('processa payload como objeto direto (não array de eventos)', function () {
            $processor = new EmailWebhookProcessor();
            $event     = $processor->process(
                makeSendGridPayload('delivered', ['notification_id' => 'notif-direto'])
            );

            expect($event->notificationId)->toBe('notif-direto');
        });

        it('define channel como "email"', function () {
            $processor = new EmailWebhookProcessor();
            $event     = $processor->process([makeSendGridPayload()]);

            expect($event->channel)->toBe('email');
        });

        it('extrai o recipient do campo email', function () {
            $processor = new EmailWebhookProcessor();
            $event     = $processor->process([
                makeSendGridPayload('delivered', ['email' => 'vip@cliente.com']),
            ]);

            expect($event->recipient)->toBe('vip@cliente.com');
        });

        /**
         * Testamos todo o mapeamento de eventos do SendGrid para DeliveryStatus.
         */
        it('mapeia "delivered" para DeliveryStatus::Delivered', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('delivered')])->status)->toBe(DeliveryStatus::Delivered);
        });

        it('mapeia "open" para DeliveryStatus::Read', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('open')])->status)->toBe(DeliveryStatus::Read);
        });

        it('mapeia "processed" para DeliveryStatus::Sent', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('processed')])->status)->toBe(DeliveryStatus::Sent);
        });

        it('mapeia "sent" para DeliveryStatus::Sent', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('sent')])->status)->toBe(DeliveryStatus::Sent);
        });

        it('mapeia "bounce" para DeliveryStatus::Failed', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('bounce')])->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia "dropped" para DeliveryStatus::Failed', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('dropped')])->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia "spam_report" para DeliveryStatus::Failed', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('spam_report')])->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia "deferred" para DeliveryStatus::Failed', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('deferred')])->status)->toBe(DeliveryStatus::Failed);
        });

        it('mapeia evento desconhecido para DeliveryStatus::Unknown', function () {
            $processor = new EmailWebhookProcessor();
            expect($processor->process([makeSendGridPayload('click')])->status)->toBe(DeliveryStatus::Unknown);
        });
    });

    describe('supportsVerification()', function () {

        it('retorna false pois SendGrid não exige verificação de URL', function () {
            expect((new EmailWebhookProcessor())->supportsVerification())->toBeFalse();
        });
    });

    describe('verify()', function () {

        it('sempre retorna false', function () {
            expect((new EmailWebhookProcessor())->verify([]))->toBeFalse();
        });
    });
});
