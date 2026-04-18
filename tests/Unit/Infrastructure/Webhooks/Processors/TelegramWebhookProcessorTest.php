<?php

use App\Domain\Webhook\DeliveryStatus;
use App\Infrastructure\Webhooks\Processors\TelegramWebhookProcessor;

describe('TelegramWebhookProcessor', function () {

    describe('validate()', function () {

        /**
         * Telegram usa um token secreto simples no header.
         * Mais direto que HMAC — o token é configurado ao registrar o webhook.
         */
        it('retorna true quando o token secreto é válido', function () {
            config(['notifications.channels.telegram.webhook_secret' => 'meu_token_telegram']);

            $processor = new TelegramWebhookProcessor();
            $result    = $processor->validate(
                ['update_id' => 123],
                ['x-telegram-bot-api-secret-token' => 'meu_token_telegram']
            );

            expect($result)->toBeTrue();
        });

        it('retorna false quando o token está errado', function () {
            config(['notifications.channels.telegram.webhook_secret' => 'token_correto']);

            $processor = new TelegramWebhookProcessor();
            $result    = $processor->validate(
                ['update_id' => 123],
                ['x-telegram-bot-api-secret-token' => 'token_errado']
            );

            expect($result)->toBeFalse();
        });

        it('retorna false quando o header está ausente', function () {
            config(['notifications.channels.telegram.webhook_secret' => 'token_correto']);

            $processor = new TelegramWebhookProcessor();
            $result    = $processor->validate(['update_id' => 123], []);

            expect($result)->toBeFalse();
        });
    });

    describe('process()', function () {

        /**
         * Telegram envia o update com message, edited_message ou callback_query.
         * O processor extrai a mensagem de qualquer um desses campos.
         */
        it('processa update com message e retorna status Delivered', function () {
            $processor = new TelegramWebhookProcessor();
            $event     = $processor->process([
                'update_id' => 1001,
                'message'   => [
                    'message_id' => 42,
                    'date'       => 1713441600,
                    'chat'       => ['id' => 987654321],
                    'text'       => 'ok',
                ],
            ]);

            expect($event->status)->toBe(DeliveryStatus::Delivered)
                ->and($event->notificationId)->toBe('42')
                ->and($event->channel)->toBe('telegram')
                ->and($event->recipient)->toBe('987654321');
        });

        it('processa update com edited_message corretamente', function () {
            $processor = new TelegramWebhookProcessor();
            $event     = $processor->process([
                'update_id'      => 1002,
                'edited_message' => [
                    'message_id' => 55,
                    'date'       => 1713441600,
                    'chat'       => ['id' => 111222333],
                ],
            ]);

            expect($event->status)->toBe(DeliveryStatus::Delivered)
                ->and($event->notificationId)->toBe('55');
        });

        it('processa callback_query pegando a mensagem interna', function () {
            $processor = new TelegramWebhookProcessor();
            $event     = $processor->process([
                'update_id'      => 1003,
                'callback_query' => [
                    'message' => [
                        'message_id' => 77,
                        'date'       => 1713441600,
                        'chat'       => ['id' => 444555666],
                    ],
                ],
            ]);

            expect($event->status)->toBe(DeliveryStatus::Delivered)
                ->and($event->notificationId)->toBe('77');
        });

        /**
         * Quando o update não tem message, edited_message ou callback_query,
         * o processor retorna Unknown — comportamento defensivo.
         */
        it('retorna status Unknown quando não há mensagem no payload', function () {
            $processor = new TelegramWebhookProcessor();
            $event     = $processor->process([
                'update_id' => 9999,
            ]);

            expect($event->status)->toBe(DeliveryStatus::Unknown)
                ->and($event->channel)->toBe('telegram');
        });

        it('define channel como "telegram" em todos os casos', function () {
            $processor = new TelegramWebhookProcessor();

            $comMensagem    = $processor->process(['update_id' => 1, 'message' => ['message_id' => 1, 'date' => time(), 'chat' => ['id' => 1]]]);
            $semMensagem    = $processor->process(['update_id' => 2]);

            expect($comMensagem->channel)->toBe('telegram')
                ->and($semMensagem->channel)->toBe('telegram');
        });
    });

    describe('supportsVerification()', function () {

        it('retorna false pois Telegram não exige verificação de URL', function () {
            expect((new TelegramWebhookProcessor())->supportsVerification())->toBeFalse();
        });
    });

    describe('verify()', function () {

        it('sempre retorna false', function () {
            expect((new TelegramWebhookProcessor())->verify([]))->toBeFalse();
        });
    });
});
