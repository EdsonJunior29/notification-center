<?php

use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationCreateData;
use App\Infrastructure\Channels\MsTeamsChannel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

function makeMsTeamsNotification(array $overrides = []): Notification
{
    return Notification::create(new NotificationCreateData(
        tenantId:       $overrides['tenantId']       ?? 'tenant_001',
        channel:        Channel::MsTeams,
        recipient:      $overrides['recipient']      ?? 'Canal Geral',
        message:        $overrides['message']        ?? 'Nova notificação do sistema',
        idempotencyKey: $overrides['idempotencyKey'] ?? 'key_teams_001',
        metadata:       $overrides['metadata']       ?? [],
        source:         null,
        sourceId:       null,
    ));
}

describe('MsTeamsChannel', function () {

    describe('send()', function () {

        beforeEach(function () {
            config(['notifications.channels.msteams.webhook_url' => 'https://outlook.office.com/webhook/TEST']);
        });

        it('retorna true quando o webhook do Teams responde com sucesso', function () {
            Http::fake(['*' => Http::response('1', 200)]);

            $channel      = new MsTeamsChannel();
            $notification = makeMsTeamsNotification();

            expect($channel->send($notification))->toBeTrue();
        });

        it('retorna false quando o webhook responde com erro (500)', function () {
            Http::fake(['*' => Http::response('Error', 500)]);

            $channel      = new MsTeamsChannel();
            $notification = makeMsTeamsNotification();

            expect($channel->send($notification))->toBeFalse();
        });

        it('retorna false e loga erro quando lança exceção de rede', function () {
            Http::fake(function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection refused');
            });

            Log::shouldReceive('error')->once();

            $channel      = new MsTeamsChannel();
            $notification = makeMsTeamsNotification();

            expect($channel->send($notification))->toBeFalse();
        });

        /**
         * MS Teams exige o formato MessageCard com campos específicos.
         * Verificamos que o payload enviado tem a estrutura correta.
         */
        it('envia payload no formato MessageCard do Teams', function () {
            Http::fake(['*' => Http::response('1', 200)]);

            $channel      = new MsTeamsChannel();
            $notification = makeMsTeamsNotification();

            $channel->send($notification);

            Http::assertSent(function ($request) {
                $data = $request->data();
                return $data['@type']    === 'MessageCard'
                    && $data['@context'] === 'http://schema.org/extensions';
            });
        });

        it('envia a mensagem correta no campo summary', function () {
            Http::fake(['*' => Http::response('1', 200)]);

            $channel      = new MsTeamsChannel();
            $notification = makeMsTeamsNotification(['message' => 'Reunião em 10 minutos!']);

            $channel->send($notification);

            Http::assertSent(fn ($request) => $request->data()['summary'] === 'Reunião em 10 minutos!');
        });

        it('envia a mensagem na section activityText', function () {
            Http::fake(['*' => Http::response('1', 200)]);

            $channel      = new MsTeamsChannel();
            $notification = makeMsTeamsNotification(['message' => 'Deploy finalizado com sucesso']);

            $channel->send($notification);

            Http::assertSent(function ($request) {
                $sections = $request->data()['sections'] ?? [];
                return ($sections[0]['activityText'] ?? '') === 'Deploy finalizado com sucesso';
            });
        });
    });

    describe('isAvailable()', function () {

        it('retorna false quando webhook_url não está configurada', function () {
            config(['notifications.channels.msteams.webhook_url' => '']);

            expect((new MsTeamsChannel())->isAvailable())->toBeFalse();
        });

        it('retorna false quando webhook_url é null', function () {
            config(['notifications.channels.msteams.webhook_url' => null]);

            expect((new MsTeamsChannel())->isAvailable())->toBeFalse();
        });

        it('retorna true quando webhook_url está configurada', function () {
            config(['notifications.channels.msteams.webhook_url' => 'https://outlook.office.com/webhook/xxx']);

            expect((new MsTeamsChannel())->isAvailable())->toBeTrue();
        });
    });
});
