<?php

use App\Domain\Exception\ChannelNotAvailableException;
use App\Domain\Notification\Channel;
use App\Domain\Ports\NotificationChannelPort;
use App\Infrastructure\Channels\EmailChannel;
use App\Infrastructure\Channels\SlackChannel;
use App\Infrastructure\Channels\SmsChannel;
use App\Infrastructure\Channels\MsTeamsChannel;
use App\Infrastructure\Factory\NotificationFactory;

describe('NotificationFactory', function () {

    /**
     * make() é o coração da factory — ele recebe um Channel enum
     * e devolve o adapter concreto correto (EmailChannel, SlackChannel, etc).
     *
     * Para o canal estar disponível, precisamos configurar o ambiente
     * via config() — equivalente a ter as variáveis no .env.
     */
    describe('make()', function () {

        it('retorna EmailChannel para Channel::Email', function () {
            // Simula MAIL_HOST configurado no ambiente
            config(['mail.mailers.smtp.host' => 'smtp.exemplo.com']);

            $factory = new NotificationFactory();
            $result  = $factory->make(Channel::Email);

            expect($result)->toBeInstanceOf(EmailChannel::class);
        });

        it('retorna SlackChannel para Channel::Slack', function () {
            config(['notification.channels.slack.webhook_url' => 'https://hooks.slack.com/services/XXX']);

            $factory = new NotificationFactory();
            $result  = $factory->make(Channel::Slack);

            expect($result)->toBeInstanceOf(SlackChannel::class);
        });

        it('retorna um objeto que implementa NotificationChannelPort', function () {
            config(['mail.mailers.smtp.host' => 'smtp.exemplo.com']);

            $factory = new NotificationFactory();
            $result  = $factory->make(Channel::Email);

            // Garante que qualquer canal respeita o contrato do Port
            expect($result)->toBeInstanceOf(NotificationChannelPort::class);
        });

        /**
         * ChannelNotAvailableException é lançada quando o canal está registrado
         * na factory mas não está configurado no ambiente (.env vazio).
         *
         * É diferente de ChannelNotRegisteredException (canal nem existe no mapa).
         */
        it('lança ChannelNotAvailableException quando Slack não está configurado', function () {
            config(['notification.channels.slack.webhook_url' => '']);

            $factory = new NotificationFactory();

            expect(fn () => $factory->make(Channel::Slack))
                ->toThrow(ChannelNotAvailableException::class);
        });

        it('lança ChannelNotAvailableException quando Email não está configurado', function () {
            config(['mail.mailers.smtp.host' => '']);

            $factory = new NotificationFactory();

            expect(fn () => $factory->make(Channel::Email))
                ->toThrow(ChannelNotAvailableException::class);
        });

        it('a mensagem da exceção informa qual canal não está configurado', function () {
            config(['notification.channels.slack.webhook_url' => '']);

            $factory = new NotificationFactory();

            expect(fn () => $factory->make(Channel::Slack))
                ->toThrow(ChannelNotAvailableException::class, 'Slack');
        });
    });

    /**
     * extend() permite registrar novos canais sem modificar o código da factory.
     * É o princípio Open/Closed (SOLID O) em ação.
     *
     * Para testar, substituímos o EmailChannel por um mock e verificamos
     * que a factory passa a retornar o novo adapter.
     */
    describe('extend()', function () {

        it('substitui um canal existente pelo novo adapter registrado', function () {
            // Cria um channel substituto que sempre está disponível
            $fakeChannel = Mockery::mock(NotificationChannelPort::class);
            $fakeChannel->shouldReceive('isAvailable')->andReturn(true);

            // Registra o mock no container do Laravel com um nome único
            app()->bind('FakeEmailAdapter', fn () => $fakeChannel);

            $factory = new NotificationFactory();
            $factory->extend('email', 'FakeEmailAdapter');

            $result = $factory->make(Channel::Email);

            // A factory agora retorna nosso mock, não o EmailChannel original
            expect($result)->toBe($fakeChannel);
        });

        it('lança ChannelNotAvailableException se o novo adapter não estiver disponível', function () {
            $fakeChannel = Mockery::mock(NotificationChannelPort::class);
            $fakeChannel->shouldReceive('isAvailable')->andReturn(false);

            app()->bind('FakeUnavailableAdapter', fn () => $fakeChannel);

            $factory = new NotificationFactory();
            $factory->extend('email', 'FakeUnavailableAdapter');

            expect(fn () => $factory->make(Channel::Email))
                ->toThrow(ChannelNotAvailableException::class);
        });
    });
});
