<?php

use App\Domain\Webhook\DeliveryStatus;
use App\Infrastructure\Webhooks\Processors\MsTeamsWebhookProcessor;

function makeMsTeamsPayload(string $type = 'message', array $overrides = []): array
{
    return [
        'type'       => $type,
        'id'         => $overrides['id']         ?? 'teams-msg-abc123',
        'timestamp'  => $overrides['timestamp']  ?? '2026-04-18T12:00:00.000Z',
        'serviceUrl' => $overrides['serviceUrl'] ?? 'https://smba.trafficmanager.net/teams.microsoft.com/',
        'conversation' => [
            'id' => $overrides['conversation_id'] ?? 'conv_xyz_789',
        ],
    ];
}

describe('MsTeamsWebhookProcessor', function () {

    describe('validate()', function () {

        /**
         * MS Teams autentica via Bearer token e valida que o serviceUrl
         * pertence ao domínio do Teams (teams.microsoft.com ou skype.com).
         * Em produção o JWT seria validado contra o Azure AD.
         */
        it('retorna true com Bearer token e serviceUrl do Teams', function () {
            $processor = new MsTeamsWebhookProcessor();
            $result    = $processor->validate(
                makeMsTeamsPayload(),
                ['authorization' => 'Bearer jwt_token_valido']
            );

            expect($result)->toBeTrue();
        });

        it('retorna true com serviceUrl do Skype', function () {
            $processor = new MsTeamsWebhookProcessor();
            $result    = $processor->validate(
                makeMsTeamsPayload('message', ['serviceUrl' => 'https://api.skype.com/']),
                ['authorization' => 'Bearer jwt_token']
            );

            expect($result)->toBeTrue();
        });

        it('retorna false quando o header Authorization não tem Bearer', function () {
            $processor = new MsTeamsWebhookProcessor();
            $result    = $processor->validate(
                makeMsTeamsPayload(),
                ['authorization' => 'Basic user:pass']
            );

            expect($result)->toBeFalse();
        });

        it('retorna false quando o header Authorization está ausente', function () {
            $processor = new MsTeamsWebhookProcessor();
            $result    = $processor->validate(makeMsTeamsPayload(), []);

            expect($result)->toBeFalse();
        });

        it('retorna false quando serviceUrl não é do Teams nem Skype', function () {
            $processor = new MsTeamsWebhookProcessor();
            $result    = $processor->validate(
                makeMsTeamsPayload('message', ['serviceUrl' => 'https://evil.com/fake']),
                ['authorization' => 'Bearer token']
            );

            expect($result)->toBeFalse();
        });
    });

    describe('process()', function () {

        /**
         * Teams mapeia seus tipos de atividade para DeliveryStatus:
         * message          → Delivered (mensagem chegou ao canal)
         * messageReaction  → Read (usuário interagiu = mais próximo de "lido")
         * outros           → Unknown
         */
        it('mapeia type "message" para DeliveryStatus::Delivered', function () {
            $processor = new MsTeamsWebhookProcessor();
            $event     = $processor->process(makeMsTeamsPayload('message'));

            expect($event->status)->toBe(DeliveryStatus::Delivered);
        });

        it('mapeia type "messageReaction" para DeliveryStatus::Read', function () {
            $processor = new MsTeamsWebhookProcessor();
            $event     = $processor->process(makeMsTeamsPayload('messageReaction'));

            expect($event->status)->toBe(DeliveryStatus::Read);
        });

        it('mapeia type desconhecido para DeliveryStatus::Unknown', function () {
            $processor = new MsTeamsWebhookProcessor();
            $event     = $processor->process(makeMsTeamsPayload('typing'));

            expect($event->status)->toBe(DeliveryStatus::Unknown);
        });

        it('define channel como "msteams"', function () {
            $processor = new MsTeamsWebhookProcessor();
            $event     = $processor->process(makeMsTeamsPayload());

            expect($event->channel)->toBe('msteams');
        });

        it('extrai o conversation id como recipient', function () {
            $processor = new MsTeamsWebhookProcessor();
            $event     = $processor->process(
                makeMsTeamsPayload('message', ['conversation_id' => 'conversa-abc-456'])
            );

            expect($event->recipient)->toBe('conversa-abc-456');
        });

        it('extrai o id da mensagem como notificationId e externalId', function () {
            $processor = new MsTeamsWebhookProcessor();
            $event     = $processor->process(
                makeMsTeamsPayload('message', ['id' => 'teams-id-xyz'])
            );

            expect($event->notificationId)->toBe('teams-id-xyz')
                ->and($event->externalId)->toBe('teams-id-xyz');
        });
    });

    describe('supportsVerification()', function () {

        it('retorna false pois MS Teams não exige verificação de URL', function () {
            expect((new MsTeamsWebhookProcessor())->supportsVerification())->toBeFalse();
        });
    });

    describe('verify()', function () {

        it('sempre retorna false', function () {
            expect((new MsTeamsWebhookProcessor())->verify([]))->toBeFalse();
        });
    });
});
