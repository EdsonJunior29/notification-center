<?php

namespace App\Infrastructure\Repository;

use App\Domain\Notification\Channel;
use App\Domain\Notification\Notification;
use App\Domain\Notification\NotificationReconstituteData;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Ports\NotificationRepositoryPort;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;


/**
 * Adpter: Implementa o NotificationRepositoryPort usando PostgreSql
 *
 * SOLID -> S: única responsabilidade - Persistir e recuperar notificações.
 *
 * SOLID -> D: O domínio conhece só NotificationRepositoryPort
 * não conhece PostgreSQL, Eloquent ou Query Builder
 *
 * Por que QueryBuiklder e não Eloquent?
 * Elequent traria acoplamento ao Laravel no domínio.
 * Query Builder fica isolado neste adapter - o domínio não sabe que existe.
 */
class PostgresNotificationRepository implements NotificationRepositoryPort
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    /**
     * Salva uma nova notificação no banco de dados com o status pending
     * Chamado pelo SendNotificationUseCase antes de publicar no kafka
     */
    public function save(Notification $notification): void
    {
       DB::table('notifications')->insert([
            'id'              => $notification->getId(),
            'tenant_id'       => $notification->getTenantId(),
            'channel'         => $notification->getChannel()->value,
            'recipient'       => $notification->getRecipient(),
            'message'         => $notification->getMessage(),
            'status'          => $notification->getStatus()->value(),
            'idempotency_key' => $notification->getIdempotencyKey(),
            'source'          => $notification->origin()['source'],
            'source_id'       => $notification->origin()['sourceId'],
            'metadata'        => json_encode($notification->metadata()),
            'attempts'        => $notification->getAttempts(),
            'created_at'      => $notification->timestamps()['createdAt']->format(self::DATE_FORMAT),
       ]);
    }

    /**
     * Atualiza o status da notificação após tentativa de envio
     * Chamado pelo consummer após processar a mensagem do kafka
     */
    public function updateStatus(Notification $notification): void
    {
        DB::table('notifications')
            ->where('id', $notification->getId())
            ->update([
                'status'        => $notification->getStatus()->value(),
                'attempts'      => $notification->getAttempts(),
                'error_message' => $notification->errorMessage(),
                'sent_at'       => $notification->timestamps()['sentAt']?->format(self::DATE_FORMAT),
                'failed_at'     => $notification->timestamps()['failedAt']?->format(self::DATE_FORMAT),
            ]);
    }

    /**
     * Atualiza o status de entrega vindo do webhook do canal externo
     * Ex: WhatsApp confirma que a mensagem foi lida
     */
    public function updateDeliveryStatus(
        string $notificationId,
        string $status,
        string $externalId,
        DateTimeImmutable $occurredAt
    ): void {
        $data = [
            'external_id' => $externalId,
            'status'      => $status,
        ];

        // Atualiza o campo correto de acordo com o status recebido
        match($status) {
            'delivered' => $data['delivered_at'] = $occurredAt->format(self::DATE_FORMAT),
            'read'      => $data['read_at']       = $occurredAt->format(self::DATE_FORMAT),
            default     => null,
        };

        DB::table('notifications')
            ->where('id', $notificationId)
            ->update($data);
    }

    /**
     * Busca notificação pela chave de idempotência
     * Usado para evitar processamento duplicado no SendNotificationUseCase
     */
    public function findByIdempotencyKey(string $key): ?Notification
    {
        $row = DB::table('notifications')
            ->where('idempotency_key', $key)
            ->first();
        
        return $row ? $this->hydrante((array) $row) : null;
    }

    /**
     * Busca notificação pelo ID
     * Usado pelo consumer para recuperar a entidade antes de enviar
     */
    public function findById(string $notificationId): ?Notification
    {
        $row = DB::table('notifications')
            ->where('id', $notificationId)
            ->first();
        
        return $row ? $this->hydrante((array) $row) : null;
    }

    /**
     * Reconstrói a entidade Notification a partir de um registro do banco
     * Padrão Reconstitution - Oposto do factory method create()
     */
    private function hydrante(array $row): Notification
    {
        return Notification::reconstitute(
            new NotificationReconstituteData(
                id:             $row['id'],
                tenantId:       $row['tenant_id'],
                channel:        Channel::from($row['channel']),
                recipient:      $row['recipient'],
                message:        $row['message'],
                status:         NotificationStatus::fromString($row['status']),
                idempotencyKey: $row['idempotency_key'],
                attempts:       $row['attempts'],
                errorMessage:   $row['error_message'] ?? null,
                source:         $row['source']        ?? null,
                sourceId:       $row['source_id']     ?? null,
                metadata:       json_decode($row['metadata'] ?? '[]', true),
            )
        );
    }
}
