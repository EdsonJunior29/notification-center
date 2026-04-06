<?php

namespace App\Application\UseCases;

use App\Application\DTOs\SendNotificationDTO;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationCreateData;
use App\Domain\Ports\NotificationProducerPort;
use App\Domain\Ports\NotificationRepositoryPort;

/**
 * Use Case: orquestra o fluxo de envio de uma notificação.
 *
 * SOLID -> S - única responsabilidade - coordernar o fluxo de envio.
 * Não sabe como salvar no banco (Fica essa responsabilidade do Repository)
 * Não sabe como publicar no Kafka (Responsabilidade fica para o Producer)
 * Só orquestra quem faz o quê e em qual ordem.
 *
 * SOLID -> D - depende de abstração (ports), não de implementações concretas.
 * NotificationRepositoryPort -> não conhece PostgreSQL.
 * NotificationProducerPort -> não conhece detalhes do kafka.
 *
 * Por que Use Case e não colocar tudo na Controller?
 * O Controller não deve conter lógica de negócio - ele só lida com HTTP.
 * O Use Case pode ser chamado por um COntroller, um Command CLI ou um Consumer Kafka
 */

class SendNotificationUseCase
{
    public function __construct(
        private readonly NotificationRepositoryPort $repository,
        private readonly NotificationProducerPort $producer
    )
    { }

    /**
     * Exeuta o fluxo de envio de uma notificação.
     *
     * Fluxo:
     * 1. Verifica idempotência - se já foi enviado, retorna o existente
     * 2. Cria a entidade Notification com status peding
     * 3. Salva no banco ANTES de publicar no Kafka
     *  (se o Kafka cair depois, temos o registro para reprocessar)
     * 4. Public no Kafka - o worker vai consumir e enviar
     */
    public function execute(SendNotificationDTO $dto): Notification
    {
        // Idempotência: verifica se já foi processado com esta chave
        // Evita duplicatas em caso de retry do cliente
        $existing = $this->repository->findByIdempotencyKey($dto->idempotencyKey);

        if ($existing !== null) {
            return $existing;
        }

        // Cria a entidade — nasce sempre com status pending
        $notification = Notification::create(
            new NotificationCreateData(
                tenantId: $dto->tenantId,
                channel: $dto->channel,
                recipient: $dto->recipient,
                message: $dto->message,
                idempotencyKey: $dto->idempotencyKey,
                source: $dto->source,
                sourceId: $dto->sourceId,
                metadata: array_merge($dto->metadata, ['subject' => $dto->subject])
            )
        );

        // Persiste como pending ANTES de publicar no Kafka
        $this->repository->save($notification);

        // Publica no Kafka — o worker vai consumir e enviar
        $this->producer->publish($notification);

        return $notification;
    }
}
