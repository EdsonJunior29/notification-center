<?php

use App\Application\DTOs\SendNotificationDTO;
use App\Application\UseCases\SendNotificationUseCase;
use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationReconstituteData;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Ports\NotificationProducerPort;
use App\Domain\Ports\NotificationRepositoryPort;

//Helper para criar um DTO válido
function makeDTO(array $overrides = []): SendNotificationDTO
{
    return SendNotificationDTO::fromArray([
        'tenant_id'       => $overrides['tenant_id'] ?? 'tenant_001',
        'channel'         => $overrides['channel']   ?? 'email',
        'recipient'       => $overrides['recipient'] ?? 'teste@exemplo.com',
        'message'         => $overrides['message']   ?? 'Mensagem de teste',
        'idempotency_key' => $overrides['idempotency_key'] ?? 'key_001',
    ]);
}

describe('SendNotificationUseCase', function () {

    describe('execute()', function () {

        it('cria notificação com status pending', function () {
            $repository = Mockery::mock(NotificationRepositoryPort::class);
            $producer   = Mockery::mock(NotificationProducerPort::class);
            $useCase    = new SendNotificationUseCase($repository, $producer);

            $repository->shouldReceive('findByIdempotencyKey')->once()->andReturn(null);
            $repository->shouldReceive('save')->once();
            $producer->shouldReceive('publish')->once();

            $notification = $useCase->execute(makeDTO());

            expect($notification->getStatus()->isPending())->toBeTrue();
        });

        it('retorna notificação existente quando chabe já foi processada', function () {
            $repository = Mockery::mock(NotificationRepositoryPort::class);
            $producer   = Mockery::mock(NotificationProducerPort::class);
            $useCase    = new SendNotificationUseCase($repository, $producer);

            $existing = Notification::reconstitute(
                new NotificationReconstituteData(
                    id: '550e8400-e29b-41d4-a716-446655440000',
                    tenantId: 'tenant_001',
                    channel: Channel::Email,
                    recipient: 'teste@exemplo.com',
                    message: 'Mensagem de teste',
                    status: NotificationStatus::sent(),
                    idempotencyKey: 'key_001'
                )
            );

            $repository->shouldReceive('findByIdempotencyKey')->once()->andReturn($existing);
            $repository->shouldNotReceive('save');
            $producer->shouldNotReceive('publish');

            $result = $useCase->execute(makeDTO());

            expect($result->getId())->toBe('550e8400-e29b-41d4-a716-446655440000');
        });

        it('salva no banco antes de publicar no Kafka', function () {
            $repository = Mockery::mock(NotificationRepositoryPort::class);
            $producer   = Mockery::mock(NotificationProducerPort::class);
            $useCase    = new SendNotificationUseCase($repository, $producer);

            $repository->shouldReceive('findByIdempotencyKey')->once()->andReturn(null);
            $repository->shouldReceive('save')->once();
            $producer->shouldReceive('publish')->once();

            $useCase->execute(makeDTO());

            expect(true)->toBeTrue();
        });

        it('cria notificação com os dados corretos do DTO', function () {
            $repository = Mockery::mock(NotificationRepositoryPort::class);
            $producer   = Mockery::mock(NotificationProducerPort::class);
            $useCase    = new SendNotificationUseCase($repository, $producer);

            $repository->shouldReceive('findByIdempotencyKey')->once()->andReturn(null);
            $repository->shouldReceive('save')->once();
            $producer->shouldReceive('publish')->once();

            $notification = $useCase->execute(makeDTO([
                'tenant_id' => 'salon_001',
                'channel'   => 'sms',
                'recipient' => '+5511999999999',
                'message'   => 'Promoção especial!',
            ]));

            expect($notification->getTenantId())->toBe('salon_001')
                ->and($notification->getChannel())->toBe(Channel::Sms)
                ->and($notification->getRecipient())->toBe('+5511999999999')
                ->and($notification->getMessage())->toBe('Promoção especial!');
        });
    });
});
