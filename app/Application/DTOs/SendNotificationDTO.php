<?php

namespace App\Application\DTOs;

use App\Domain\Notification\Channel;

/**
 * DTO (Data Transfer Object) - Objeto simples que transforma dados entre camadas.
 * Recebe os dados do Controller (Http) e os entrega ao UseCase (Application).
 *
 * SOLID -> S - Única responsabilidade - Transportar dados de request até o use case.
 *
 * Por que DTO e não array?
 * Arrays não tem tipagem - um erro de digitação no índice só aparece em runtime.
 * O DTO quebra em tempo de análise estática, antes de rodar o código.
 */

final class SendNotificationDTO
{
    public function __construct(
        public readonly string $tenantId,
        public readonly Channel $channel,
        public readonly string $recipient,
        public readonly string $message,
        public readonly string $idempotencyKey,
        public readonly ?string $subject = null,
        public readonly ?string $source = null,
        public readonly ?string $sourceId = null,
        public readonly array $metadata = []
    ) {
    }

    /**
     * Cria o DTO a partir de um array vaido vindo do Controller.
     * Centraliza a conversão de array -> DTO em um único lugar.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            tenantId: $data['tenant_id'],
            channel: Channel::from($data['channel']),
            recipient: $data['recipient'],
            message: $data['message'],
            idempotencyKey: $data['idempotency_key'] ?? self::generateKey($data),
            subject: $data['subject'] ?? null,
            source: $data['source'] ?? null,
            sourceId: $data['source_id'] ?? null,
            metadata: $data['metadata'] ?? []
        );
    }

    /**
     * Gera uma chave de idempotência quando não informada pelo cliente.
     * Garante que o mesmo envio não aconteça duas vezes na mesma hora,
     * mesmo que o cliente não envie a chave explicitamente.
     */
    private static function generateKey(array $data): string
    {
        return hash('sha256', implode('|', [
            $data['tenant_id'],
            $data['channel'],
            $data['recipient'],
            $data['message'],
            now()->format('Y-m-d-H')
        ]));
    }
}
