<?php

use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationCreateData;
use App\Infrastructure\Channels\SlackChannel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Helper local — cria uma notificação de Slack válida para os testes
function makeSlackNotification(array $overrides = []): Notification
{
    return Notification::create(new NotificationCreateData(
        tenantId:       $overrides['tenantId']       ?? 'tenant_001',
        channel:        Channel::Slack,
        recipient:      $overrides['recipient']      ?? '#geral',
        message:        $overrides['message']        ?? 'Mensagem de teste',
        idempotencyKey: $overrides['idempotencyKey'] ?? 'key_slack_001',
        metadata:       $overrides['metadata']       ?? [],
        source:         null,
        sourceId:       null,
    ));
}

describe('SlackChannel', function () {

    describe('send()', function () {

        // Garante que o canal está configurado antes de cada teste de send()
        beforeEach(function () {
            config(['notification.channels.slack.webhook_url' => 'https://hooks.slack.com/services/TEST/TEST/TEST']);
        });

        /**
         * Http::fake() é o equivalente ao Mail::fake() para chamadas HTTP.
         * Ele intercepta qualquer Http::post() / Http::get() e devolve
         * a resposta que você configurar — sem fazer requisição real.
         *
         * O '*' significa "qualquer URL".
         * Http::response('ok', 200) simula o Slack respondendo com sucesso.
         */
        it('retorna true quando o webhook do Slack responde com sucesso', function () {
            Http::fake([
                '*' => Http::response('ok', 200),
            ]);

            $channel      = new SlackChannel();
            $notification = makeSlackNotification();

            $result = $channel->send($notification);

            expect($result)->toBeTrue();
        });

        it('retorna false quando o webhook do Slack responde com erro (500)', function () {
            Http::fake([
                '*' => Http::response('Internal Server Error', 500),
            ]);

            $channel      = new SlackChannel();
            $notification = makeSlackNotification();

            $result = $channel->send($notification);

            expect($result)->toBeFalse();
        });

        it('retorna false quando o webhook responde com 4xx (ex: URL inválida)', function () {
            Http::fake([
                '*' => Http::response('Not Found', 404),
            ]);

            $channel      = new SlackChannel();
            $notification = makeSlackNotification();

            $result = $channel->send($notification);

            expect($result)->toBeFalse();
        });

        /**
         * Http::fake() também aceita uma closure que lança exceção.
         * Isso simula falha de rede, timeout, DNS, etc.
         *
         * Log::shouldReceive('error')->once() garante que o canal
         * logou o erro — sem isso, teríamos um erro silencioso.
         */
        it('retorna false e registra erro quando lança exceção de rede', function () {
            Http::fake(function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
            });

            Log::shouldReceive('error')->once();

            $channel      = new SlackChannel();
            $notification = makeSlackNotification();

            $result = $channel->send($notification);

            expect($result)->toBeFalse();
        });

        /**
         * Http::assertSent() verifica se uma requisição foi feita
         * com os dados corretos. A closure recebe o Request e
         * deve retornar true se ele corresponde ao esperado.
         */
        it('envia o recipient correto como channel no payload', function () {
            Http::fake(['*' => Http::response('ok', 200)]);

            $channel      = new SlackChannel();
            $notification = makeSlackNotification(['recipient' => '#vendas']);

            $channel->send($notification);

            Http::assertSent(function ($request) {
                return $request->data()['channel'] === '#vendas';
            });
        });

        it('envia a mensagem correta no payload', function () {
            Http::fake(['*' => Http::response('ok', 200)]);

            $channel      = new SlackChannel();
            $notification = makeSlackNotification(['message' => 'Promoção especial!']);

            $channel->send($notification);

            Http::assertSent(function ($request) {
                return $request->data()['text'] === 'Promoção especial!';
            });
        });

        it('envia o username "Notification Center" no payload', function () {
            Http::fake(['*' => Http::response('ok', 200)]);

            $channel      = new SlackChannel();
            $notification = makeSlackNotification();

            $channel->send($notification);

            Http::assertSent(function ($request) {
                return $request->data()['username'] === 'Notification Center';
            });
        });
    });

    describe('isAvailable()', function () {

        /**
         * config() permite alterar configurações do Laravel em tempo de teste
         * sem modificar nenhum arquivo — a mudança vale só para aquele teste.
         */
        it('retorna false quando a webhook URL não está configurada', function () {
            config(['notification.channels.slack.webhook_url' => '']);

            $channel = new SlackChannel();

            expect($channel->isAvailable())->toBeFalse();
        });

        it('retorna false quando a webhook URL é null', function () {
            config(['notification.channels.slack.webhook_url' => null]);

            $channel = new SlackChannel();

            expect($channel->isAvailable())->toBeFalse();
        });

        it('retorna true quando a webhook URL está configurada', function () {
            config(['notification.channels.slack.webhook_url' => 'https://hooks.slack.com/services/XXX/YYY/ZZZ']);

            $channel = new SlackChannel();

            expect($channel->isAvailable())->toBeTrue();
        });
    });
});
