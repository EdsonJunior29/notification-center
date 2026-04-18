<?php

use App\Application\UseCases\ProcessDeliveryStatusUseCase;
use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationCreateData;
use App\Domain\Ports\NotificationRepositoryPort;
use App\Domain\Ports\StatusProducerPort;
use App\Domain\Webhook\DeliveryStatus;
use App\Domain\Webhook\DeliveryStatusEvent;

function makeDeliveryEvent(array $overrides = []): DeliveryStatusEvent
{
    return new DeliveryStatusEvent(
        notificationId: $overrides['notificationId'] ?? 'uuid-notif-123',
        externalId:     $overrides['externalId']     ?? 'ext_msg_456',
        status:         $overrides['status']         ?? DeliveryStatus::Delivered,
        channel:        $overrides['channel']        ?? 'email',
        occurredAt:     $overrides['occurredAt']     ?? new DateTimeImmutable('2026-04-18 12:00:00'),
        recipient:      $overrides['recipient']      ?? 'teste@exemplo.com',
        raw:            $overrides['raw']            ?? [],
    );
}

function makeExistingNotification(): Notification
{
    return Notification::create(new NotificationCreateData(
        tenantId:       'tenant_001',
        channel:        Channel::Email,
        recipient:      'teste@exemplo.com',
        message:        'Mensagem de teste',
        idempotencyKey: 'key_process_001',
        source:         null,
        sourceId:       null,
        metadata:       [],
    ));
}

describe('ProcessDeliveryStatusUseCase', function () {

    /**
     * Mockery::mock() cria um "dublê" do objeto real.
     * shouldReceive() define qual método esperamos que seja chamado.
     * shouldNotReceive() garante que um método NÃO seja chamado.
     *
     * Isso nos permite testar o Use Case isolado, sem banco de dados real
     * e sem Kafka real — só a lógica de orquestração.
     */
    describe('execute()', function () {

        it('busca a notificação pelo id do evento', function () {
            $repository     = Mockery::mock(NotificationRepositoryPort::class);
            $statusProducer = Mockery::mock(StatusProducerPort::class);
            $useCase        = new ProcessDeliveryStatusUseCase($repository, $statusProducer);

            $event        = makeDeliveryEvent(['notificationId' => 'uuid-notif-123']);
            $notification = makeExistingNotification();

            // with() verifica que o método foi chamado com o argumento correto
            $repository->shouldReceive('findById')->once()->with('uuid-notif-123')->andReturn($notification);
            $repository->shouldReceive('updateDeliveryStatus')->once();
            $statusProducer->shouldReceive('publish')->once();

            $useCase->execute($event);
        });

        it('atualiza o status de entrega no banco com os dados corretos', function () {
            $repository     = Mockery::mock(NotificationRepositoryPort::class);
            $statusProducer = Mockery::mock(StatusProducerPort::class);
            $useCase        = new ProcessDeliveryStatusUseCase($repository, $statusProducer);

            $occurredAt = new DateTimeImmutable('2026-04-18 14:30:00');
            $event      = makeDeliveryEvent([
                'notificationId' => 'uuid-notif-123',
                'externalId'     => 'whatsapp_msg_789',
                'status'         => DeliveryStatus::Read,
                'occurredAt'     => $occurredAt,
            ]);

            $repository->shouldReceive('findById')->once()->andReturn(makeExistingNotification());

            /**
             * Mockery não suporta named parameters no with().
             * Usamos withArgs() com closure para verificar cada argumento.
             * A ordem segue a assinatura: (notificationId, status, externalId, occurredAt)
             */
            $repository->shouldReceive('updateDeliveryStatus')
                ->once()
                ->withArgs(function (string $notificationId, string $status, string $externalId, DateTimeImmutable $at) use ($occurredAt) {
                    return $notificationId === 'uuid-notif-123'
                        && $status         === 'read'
                        && $externalId     === 'whatsapp_msg_789'
                        && $at             === $occurredAt;
                });

            $statusProducer->shouldReceive('publish')->once();

            $useCase->execute($event);
        });

        it('publica o evento no Kafka para outros sistemas consumirem', function () {
            $repository     = Mockery::mock(NotificationRepositoryPort::class);
            $statusProducer = Mockery::mock(StatusProducerPort::class);
            $useCase        = new ProcessDeliveryStatusUseCase($repository, $statusProducer);

            $event = makeDeliveryEvent();

            $repository->shouldReceive('findById')->once()->andReturn(makeExistingNotification());
            $repository->shouldReceive('updateDeliveryStatus')->once();

            // Verifica que publish() recebe exatamente o mesmo evento
            $statusProducer->shouldReceive('publish')->once()->with($event);

            $useCase->execute($event);
        });

        /**
         * Cenário defensivo: webhook chegou mas a notificação não existe no banco.
         * O Use Case deve ignorar silenciosamente — sem atualizar banco nem Kafka.
         */
        it('não faz nada quando a notificação não é encontrada no banco', function () {
            $repository     = Mockery::mock(NotificationRepositoryPort::class);
            $statusProducer = Mockery::mock(StatusProducerPort::class);
            $useCase        = new ProcessDeliveryStatusUseCase($repository, $statusProducer);

            $repository->shouldReceive('findById')->once()->andReturn(null);
            $repository->shouldNotReceive('updateDeliveryStatus');
            $statusProducer->shouldNotReceive('publish');

            $useCase->execute(makeDeliveryEvent(['notificationId' => 'uuid-inexistente']));

            expect(true)->toBeTrue();
        });

        it('não publica no Kafka quando a notificação não existe', function () {
            $repository     = Mockery::mock(NotificationRepositoryPort::class);
            $statusProducer = Mockery::mock(StatusProducerPort::class);
            $useCase        = new ProcessDeliveryStatusUseCase($repository, $statusProducer);

            $repository->shouldReceive('findById')->once()->andReturn(null);
            $statusProducer->shouldNotReceive('publish');

            $useCase->execute(makeDeliveryEvent());

            expect(true)->toBeTrue();
        });

        it('processa status Delivered corretamente', function () {
            $repository     = Mockery::mock(NotificationRepositoryPort::class);
            $statusProducer = Mockery::mock(StatusProducerPort::class);
            $useCase        = new ProcessDeliveryStatusUseCase($repository, $statusProducer);

            $repository->shouldReceive('findById')->once()->andReturn(makeExistingNotification());
            $repository->shouldReceive('updateDeliveryStatus')
                ->once()
                ->withArgs(fn ($_id, string $status) => $status === 'delivered');
            $statusProducer->shouldReceive('publish')->once();

            $useCase->execute(makeDeliveryEvent(['status' => DeliveryStatus::Delivered]));
        });
    });
});
