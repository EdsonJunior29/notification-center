<?php

namespace App\Domain\Notification;

// Objeto de dados para criação de notificação
// Agrupa os parâmetros do factory method create()
// Resolve o aviso do Sonar: "function has more than 7 parameters"
final class NotificationCreateData
{
    public function __construct(
        public readonly string  $tenantId,
        public readonly Channel $channel,
        public readonly string  $recipient,
        public readonly string  $message,
        public readonly string  $idempotencyKey,
        public readonly ?string $source   = null,
        public readonly ?string $sourceId = null,
        public readonly array   $metadata = [],
    ) {}
}
