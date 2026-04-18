<?php

use App\Domain\Ports\WebhookProcessorPort;
use App\Infrastructure\Webhooks\Processors\EmailWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\MsTeamsWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\SlackWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\SmsWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\TelegramWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\WhatsAppWebhookProcessor;
use App\Infrastructure\Webhooks\WebhookProcessorFactory;

describe('WebhookProcessorFactory', function () {

    describe('make()', function () {

        /**
         * Testamos que cada string de canal retorna o processor correto.
         * A string vem da URL: POST /api/v1/webhooks/{channel}
         */
        it('retorna WhatsAppWebhookProcessor para "whatsapp"', function () {
            $factory = new WebhookProcessorFactory();
            expect($factory->make('whatsapp'))->toBeInstanceOf(WhatsAppWebhookProcessor::class);
        });

        it('retorna TelegramWebhookProcessor para "telegram"', function () {
            $factory = new WebhookProcessorFactory();
            expect($factory->make('telegram'))->toBeInstanceOf(TelegramWebhookProcessor::class);
        });

        it('retorna SmsWebhookProcessor para "sms"', function () {
            $factory = new WebhookProcessorFactory();
            expect($factory->make('sms'))->toBeInstanceOf(SmsWebhookProcessor::class);
        });

        it('retorna SlackWebhookProcessor para "slack"', function () {
            $factory = new WebhookProcessorFactory();
            expect($factory->make('slack'))->toBeInstanceOf(SlackWebhookProcessor::class);
        });

        it('retorna MsTeamsWebhookProcessor para "msteams"', function () {
            $factory = new WebhookProcessorFactory();
            expect($factory->make('msteams'))->toBeInstanceOf(MsTeamsWebhookProcessor::class);
        });

        it('retorna EmailWebhookProcessor para "email"', function () {
            $factory = new WebhookProcessorFactory();
            expect($factory->make('email'))->toBeInstanceOf(EmailWebhookProcessor::class);
        });

        it('todos os processors implementam WebhookProcessorPort', function () {
            $factory   = new WebhookProcessorFactory();
            $channels  = ['whatsapp', 'telegram', 'sms', 'slack', 'msteams', 'email'];

            foreach ($channels as $channel) {
                expect($factory->make($channel))->toBeInstanceOf(WebhookProcessorPort::class);
            }
        });

        /**
         * Canal não registrado deve lançar InvalidArgumentException com
         * mensagem informativa — facilita debug quando alguém tenta usar
         * um canal que ainda não foi implementado.
         */
        it('lança InvalidArgumentException para canal não registrado', function () {
            $factory = new WebhookProcessorFactory();

            expect(fn () => $factory->make('instagram'))
                ->toThrow(\InvalidArgumentException::class);
        });

        it('a mensagem da exceção informa o canal inválido', function () {
            $factory = new WebhookProcessorFactory();

            expect(fn () => $factory->make('instagram'))
                ->toThrow(\InvalidArgumentException::class, 'instagram');
        });

        it('a mensagem da exceção lista os canais disponíveis', function () {
            $factory = new WebhookProcessorFactory();

            expect(fn () => $factory->make('discord'))
                ->toThrow(\InvalidArgumentException::class, 'whatsapp');
        });
    });

    describe('extend()', function () {

        it('registra novo processor e o resolve corretamente', function () {
            $fakeProcessor = Mockery::mock(WebhookProcessorPort::class);

            // Registra o mock no container do Laravel
            app()->bind('FakeWebhookProcessor', fn () => $fakeProcessor);

            $factory = new WebhookProcessorFactory();
            $factory->extend('instagram', 'FakeWebhookProcessor');

            $result = $factory->make('instagram');

            expect($result)->toBe($fakeProcessor);
        });

        it('substitui um processor existente pelo novo registrado', function () {
            $fakeProcessor = Mockery::mock(WebhookProcessorPort::class);

            app()->bind('FakeSlackProcessor', fn () => $fakeProcessor);

            $factory = new WebhookProcessorFactory();
            $factory->extend('slack', 'FakeSlackProcessor');

            $result = $factory->make('slack');

            expect($result)->toBe($fakeProcessor);
        });
    });
});
