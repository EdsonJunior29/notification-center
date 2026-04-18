<?php

use App\Domain\Webhook\DeliveryStatus;
use App\Infrastructure\Webhooks\Processors\SlackWebhookProcessor;

// Helper — gera assinatura HMAC válida no formato do Slack
function makeSlackSignature(array $payload, string $secret, int $timestamp): string
{
    $baseString = "v0:{$timestamp}:" . json_encode($payload);
    return 'v0=' . hash_hmac('sha256', $baseString, $secret);
}

// Helper — monta headers válidos do Slack
function makeSlackHeaders(array $payload, string $secret, ?int $timestamp = null): array
{
    $ts = $timestamp ?? time();
    return [
        'x-slack-signature'         => makeSlackSignature($payload, $secret, $ts),
        'x-slack-request-timestamp' => (string) $ts,
    ];
}

describe('SlackWebhookProcessor', function () {

    describe('validate()', function () {

        it('retorna true quando a assinatura HMAC é válida', function () {
            $secret  = 'slack_signing_secret';
            $payload = ['type' => 'event_callback', 'event' => ['ts' => '1713441600']];

            config(['notifications.channels.slack.signing_secret' => $secret]);

            $processor = new SlackWebhookProcessor();
            $result    = $processor->validate($payload, makeSlackHeaders($payload, $secret));

            expect($result)->toBeTrue();
        });

        it('retorna false quando a assinatura está errada', function () {
            config(['notifications.channels.slack.signing_secret' => 'secret_correto']);

            $processor = new SlackWebhookProcessor();
            $result    = $processor->validate(
                ['type' => 'event_callback'],
                [
                    'x-slack-signature'         => 'v0=assinatura_invalida',
                    'x-slack-request-timestamp' => (string) time(),
                ]
            );

            expect($result)->toBeFalse();
        });

        /**
         * Proteção contra replay attack:
         * O Slack inclui o timestamp do request na assinatura.
         * Se o request tiver mais de 5 minutos (300s), é rejeitado —
         * isso impede que alguém capture e reenvie um request antigo válido.
         */
        it('retorna false quando o timestamp tem mais de 5 minutos (replay attack)', function () {
            $secret    = 'secret';
            $payload   = ['type' => 'event_callback'];
            $oldTimestamp = time() - 301; // 5 minutos e 1 segundo atrás

            config(['notifications.channels.slack.signing_secret' => $secret]);

            $processor = new SlackWebhookProcessor();
            $result    = $processor->validate(
                $payload,
                makeSlackHeaders($payload, $secret, $oldTimestamp)
            );

            expect($result)->toBeFalse();
        });

        it('retorna false quando o header de timestamp está ausente', function () {
            config(['notifications.channels.slack.signing_secret' => 'secret']);

            $processor = new SlackWebhookProcessor();
            $result    = $processor->validate(['type' => 'event_callback'], []);

            expect($result)->toBeFalse();
        });
    });

    describe('process()', function () {

        /**
         * O Slack faz uma verificação via POST com type=url_verification
         * ao registrar a URL. O processor deve tratar isso sem quebrar.
         */
        it('processa url_verification retornando evento neutro', function () {
            $processor = new SlackWebhookProcessor();
            $event     = $processor->process([
                'type'      => 'url_verification',
                'challenge' => 'challenge_xyz',
            ]);

            expect($event->notificationId)->toBe('verification')
                ->and($event->channel)->toBe('slack')
                ->and($event->status)->toBe(DeliveryStatus::Unknown);
        });

        it('define status como Delivered para eventos normais', function () {
            $processor = new SlackWebhookProcessor();
            $event     = $processor->process([
                'type'  => 'event_callback',
                'event' => [
                    'ts'      => '1713441600',
                    'channel' => '#geral',
                ],
            ]);

            expect($event->status)->toBe(DeliveryStatus::Delivered);
        });

        it('define channel como "slack"', function () {
            $processor = new SlackWebhookProcessor();
            $event     = $processor->process([
                'type'  => 'event_callback',
                'event' => ['ts' => '1713441600'],
            ]);

            expect($event->channel)->toBe('slack');
        });

        it('extrai o recipient do campo event.channel', function () {
            $processor = new SlackWebhookProcessor();
            $event     = $processor->process([
                'type'  => 'event_callback',
                'event' => [
                    'ts'      => '1713441600',
                    'channel' => '#vendas',
                ],
            ]);

            expect($event->recipient)->toBe('#vendas');
        });
    });

    describe('supportsVerification()', function () {

        it('retorna true pois Slack faz challenge via POST', function () {
            expect((new SlackWebhookProcessor())->supportsVerification())->toBeTrue();
        });
    });

    describe('verify()', function () {

        it('retorna o challenge quando presente nos queryParams', function () {
            $processor = new SlackWebhookProcessor();
            $result    = $processor->verify(['challenge' => 'meu_challenge_123']);

            expect($result)->toBe('meu_challenge_123');
        });

        it('retorna false quando challenge não está presente', function () {
            $processor = new SlackWebhookProcessor();
            $result    = $processor->verify([]);

            expect($result)->toBeFalse();
        });
    });
});
