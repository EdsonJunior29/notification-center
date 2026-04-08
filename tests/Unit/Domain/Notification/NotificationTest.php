<?php

use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationCreateData;
use App\Domain\Notification\NotificationReconstituteData;
use App\Domain\Notification\NotificationStatus;

function makeNotification(array $overrides = []): Notification
{
    return Notification::create(new NotificationCreateData (
        tenantId: $overrides['tenantId'] ?? 'tenant_001',
        channel:  $overrides['channel'] ?? Channel::Email,
        recipient: $overrides['recipient'] ?? 'teste@xemplo.com',
        message: $overrides['message'] ?? 'Mensagem de Teste',
        idempotencyKey: $overrides['idempotencyKey'] ?? 'key_001',
        source: $overrides['source'] ?? null,
        sourceId: $overrides['sourceId'] ?? null,
        metadata: $overrides['metadata'] ?? [],
    ));
}

describe('Notification', function () {

    describe('create()', function () {

        it('cria notificação com status peding', function () {
            $notification = makeNotification();
            expect($notification->getStatus()->isPending())->toBeTrue();
        });

        it('cria notificações com id único', function () {
            $a = makeNotification(['idempotencyKey' => 'key_001']);
            $b = makeNotification(['idempotencyKey' => 'key_002']);

            expect($a->getId())->not->tobe($b->getId());
        });

        it('cria notificações com os dados corretos', function () {
            $notification = makeNotification([
                'tenantId'  => 'salon_001',
                'channel'   => Channel::Sms,
                'recipient' => '+5511999999999',
                'message'   => 'Promoção especial!',
            ]);

            expect($notification->getTenantId())->toBe('salon_001')
                ->and($notification->getChannel())->toBe(Channel::Sms)
                ->and($notification->getRecipient())->toBe('+5511999999999')
                ->and($notification->getMessage())->tobe('Promoção especial!');
        });

        it('cria notificação com attempts zerado', function () {
            $notification = makeNotification();
            expect($notification->getAttempts())->toBe(0);
        });

        it('cria notificação com createdAt definido', function () {
            $notification = makeNotification();
            expect($notification->timestamps()['createdAt'])->toBeInstanceOf(\DateTimeImmutable::class);
        });

        it('cria notificação com sentAt nulo', function () {
            $notification = makeNotification();
            expect($notification->timestamps()['sentAt'])->toBeNull();
        });

        it('cria notificação com failedAt nulo', function () {
            $notification = makeNotification();
            expect($notification->timestamps()['failedAt'])->toBeNull();
        });
    });

    describe('markAsSent()', function () {

        it('muda status para sent', function () {
            $notification = makeNotification();
            $notification->markAsSent();
            
            expect($notification->getStatus()->isSent())->toBeTrue();
        });

        it('define sentAt ao marcar como sent', function () {
            $notification = makeNotification();
            $notification->markAsSent();

            expect($notification->timestamps()['sentAt'])->toBeInstanceOf(\DateTimeImmutable::class);
        });

        it('incrementa attempts ao marcar como sent', function () {
            $notification = makeNotification();
            $notification->markAsSent();

            expect($notification->getAttempts())->toBe(1);
        });

        it('lança exceção se já estiver sent', function () {
            $notification = makeNotification();
            $notification->markAsSent();

            expect(fn () => $notification->markAsSent())
                ->toThrow(\DomainException::class);
        });
    });

    describe('markAsFailed()', function () {

        it('muda status para failed', function () {
            $notification = makeNotification();
            $notification->markAsFailed('Erro de conexão');

            expect($notification->getStatus()->isFailed())->toBeTrue();
        });

        it('define failedAt ao marcar como failed', function () {
            $notification = makeNotification();
            $notification->markAsFailed('Erro na conexão');

            expect($notification->timestamps()['failedAt'])->toBeInstanceOf(\DateTimeImmutable::class);
        });

        it('salva a mensagem de erro', function () {
            $notification = makeNotification();
            $notification->markAsFailed('Timeout na API do Slack');

            expect($notification->errorMessage())->toBe('Timeout na API do Slack');
        });

        it('incrementa attempts ao marcar como failed', function () {
            $notification = makeNotification();
            $notification->markAsFailed('Erro');

            expect($notification->getAttempts())->toBe(1);
        });
    });

    describe('canRetry', function () {

        it('retorna true se falhou e tentativas menor que o máximo', function () {
            $notification = makeNotification();
            $notification->markAsFailed('Erro');

            expect($notification->canRetry())->toBeTrue();
        });

        it('retorna false se atingiu o máximo de tentativas', function () {
            $notification = Notification::reconstitute(
                new NotificationReconstituteData(
                    id:             '550e8400-e29b-41d4-a716-44665544000074',
                    tenantId:       'tenant_001',
                    channel:        Channel::Email,
                    recipient:      'teste@exemplo.com',
                    message:        'Mensagem',
                    status:         NotificationStatus::failed(),
                    idempotencyKey: 'key_001',
                    attempts:       3,
                )
            );

            expect($notification->canRetry(3))->toBeFalse();
        });

        it('retorna false se o status não for failed', function () {
            $notification = makeNotification();

            expect($notification->canRetry())->toBeFalse();
        });
    });

    describe('reconstitute()', function () {

        it('reconstrói notification com status sent', function () {
            $notification = Notification::reconstitute(
                new NotificationReconstituteData(
                    id:             '550e8400-e29b-41d4-a716-446655440000',
                    tenantId:       'tenant_001',
                    channel:        Channel::Email,
                    recipient:      'teste@exemplo.com',
                    message:        'Mensagem',
                    status:         NotificationStatus::sent(),
                    idempotencyKey: 'key_001',
                    attempts:       1,
                )
            );

            expect($notification->getStatus()->isSent())->toBeTrue()
                ->and($notification->getId())->toBe('550e8400-e29b-41d4-a716-446655440000')
                ->and($notification->getAttempts())->toBe(1);
        });
    });
});
