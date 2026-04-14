<?php

namespace App\Application\UseCases;

use App\Domain\Ports\NotificationRepositoryPort;
use App\Domain\Webhook\DeliveryStatusEvent;
use App\Infrastructure\Kafka\Producer\StatusProducer;

/**
 * Use Case: processa o retorno de status de entrega vindo dos webhooks
 *
 * SOLID → S: única responsabilidade — atualizar status e publicar evento
 *
 * SOLID → D: depende de abstrações (ports), não de implementações concretas
 *  NotificationRepositoryPort → não conhece PostgreSQL
 *  StatusProducer → publica no Kafka para outros sistemas saberem
 *
 * Fluxo:
 * 1. Recebe o DeliveryStatusEvent normalizado pelo processor
 * 2. Busca a notificação no banco pelo notification_id
 * 3. Atualiza o status de entrega no banco
 * 4. Publica no Kafka para outros sistemas consumirem
 *    Ex: salon-api consome e sabe que a promoção foi lida
 */
class ProcessDeliveryStatusUseCase
{
    public function __construct(
        private readonly NotificationRepositoryPort $repository,
        private readonly StatusProducer             $statusProducer,
    ) {}

    /**
     * Executa o processamento do evento de status de entrega
     */
    public function execute(DeliveryStatusEvent $event): void
    {
        $notification = $this->repository->findById($event->notificationId);

        // Webhook chegou mas não encontramos a notificação
        // Pode acontecer em ambientes de teste ou mensagens antigas
        if ($notification === null) {
            return;
        }

        // Atualiza o status de entrega no banco
        $this->repository->updateDeliveryStatus(
            notificationId: $event->notificationId,
            status:         $event->status->value,
            externalId:     $event->externalId,
            occurredAt:     $event->occurredAt,
        );

        // Publica no Kafka para outros sistemas saberem
        // Ex: salon-api consome e sabe que a promoção foi lida pelo cliente
        $this->statusProducer->publish($event);
    }
}
