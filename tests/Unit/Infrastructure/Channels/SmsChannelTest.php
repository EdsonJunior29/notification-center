<?php

use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationCreateData;
use App\Infrastructure\Channels\SmsChannel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

function makeSmsNotification(array $overrides = []): Notification
{
    return Notification::create(new NotificationCreateData(
        tenantId:       $overrides['tenantId']       ?? 'tenant_001',
        channel:        Channel::Sms,
        recipient:      $overrides['recipient']      ?? '+5511999999999',
        message:        $overrides['message']        ?? 'Sua consulta foi confirmada',
        idempotencyKey: $overrides['idempotencyKey'] ?? 'key_sms_001',
        metadata:       $overrides['metadata']       ?? [],
        source:         null,
        sourceId:       null,
    ));
}

describe('SmsChannel', function () {

    describe('send()', function () {

        beforeEach(function () {
            config([
                'notifications.channels.sms.api_url' => 'https://api.sms-provider.com/send',
                'notifications.channels.sms.api_key' => 'sk_test_abc123',
            ]);
        });

        it('retorna true quando a API responde com sucesso', function () {
            Http::fake(['*' => Http::response(['id' => 'msg_123'], 200)]);

            $channel      = new SmsChannel();
            $notification = makeSmsNotification();

            expect($channel->send($notification))->toBeTrue();
        });

        it('retorna false quando a API responde com erro (500)', function () {
            Http::fake(['*' => Http::response('Internal Server Error', 500)]);

            $channel      = new SmsChannel();
            $notification = makeSmsNotification();

            expect($channel->send($notification))->toBeFalse();
        });

        it('retorna false quando a API responde com 4xx', function () {
            Http::fake(['*' => Http::response('Unauthorized', 401)]);

            $channel      = new SmsChannel();
            $notification = makeSmsNotification();

            expect($channel->send($notification))->toBeFalse();
        });

        it('retorna false e loga erro quando lança exceção de rede', function () {
            Http::fake(function () {
                throw new \Illuminate\Http\Client\ConnectionException('Timeout');
            });

            Log::shouldReceive('error')->once();

            $channel      = new SmsChannel();
            $notification = makeSmsNotification();

            expect($channel->send($notification))->toBeFalse();
        });

        it('envia o número correto no campo "to"', function () {
            Http::fake(['*' => Http::response('ok', 200)]);

            $channel      = new SmsChannel();
            $notification = makeSmsNotification(['recipient' => '+5521988887777']);

            $channel->send($notification);

            Http::assertSent(fn ($request) => $request->data()['to'] === '+5521988887777');
        });

        it('envia a mensagem correta no payload', function () {
            Http::fake(['*' => Http::response('ok', 200)]);

            $channel      = new SmsChannel();
            $notification = makeSmsNotification(['message' => 'Lembrete: consulta às 14h']);

            $channel->send($notification);

            Http::assertSent(fn ($request) => $request->data()['message'] === 'Lembrete: consulta às 14h');
        });
    });

    describe('isAvailable()', function () {

        it('retorna false quando api_url não está configurada', function () {
            config([
                'notifications.channels.sms.api_url' => '',
                'notifications.channels.sms.api_key' => 'key_123',
            ]);

            expect((new SmsChannel())->isAvailable())->toBeFalse();
        });

        it('retorna false quando api_key não está configurada', function () {
            config([
                'notifications.channels.sms.api_url' => 'https://api.sms.com/send',
                'notifications.channels.sms.api_key' => '',
            ]);

            expect((new SmsChannel())->isAvailable())->toBeFalse();
        });

        it('retorna false quando ambas as configs estão ausentes', function () {
            config([
                'notifications.channels.sms.api_url' => '',
                'notifications.channels.sms.api_key' => '',
            ]);

            expect((new SmsChannel())->isAvailable())->toBeFalse();
        });

        it('retorna true quando api_url e api_key estão configuradas', function () {
            config([
                'notifications.channels.sms.api_url' => 'https://api.sms.com/send',
                'notifications.channels.sms.api_key' => 'sk_live_abc123',
            ]);

            expect((new SmsChannel())->isAvailable())->toBeTrue();
        });
    });
});
