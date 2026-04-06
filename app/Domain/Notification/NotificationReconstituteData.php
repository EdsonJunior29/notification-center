<?php

namespace App\Domain\Notification;

// Objeto de dados para reconstituição de notificação a partir do banco
// Agrupa os parâmetros do método reconstitute()
// Resolve o aviso do Sonar: "function has more than 7 parameters"
final class NotificationReconstituteData
{
    public function __construct(
        public readonly string             $id,
        public readonly string             $tenantId,
        public readonly Channel            $channel,
        public readonly string             $recipient,
        public readonly string             $message,
        public readonly NotificationStatus $status,
        public readonly string             $idempotencyKey,
        public readonly int                $attempts     = 0,
        public readonly ?string            $errorMessage = null,
        public readonly ?string            $source       = null,
        public readonly ?string            $sourceId     = null,
        public readonly array              $metadata     = [],
    ) {}
}
