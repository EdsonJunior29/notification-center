<?php

namespace App\Domain\Webhook;

use DateTimeImmutable;

/**
 * Value Object -> imutável que representa o resultado normalizado de qualquer webhhok
 * de status de entrega, independente do canal ou formato original do webhook recebido.
 *
 * SOLID -> Single Responsibility Principle -> esta classe tem a única responsabilidade
 * de representar o evento de status de entrega de forma consistente e imutável, sem se preocupar com a origem ou formato do webhook.
 *
 * Padão Value Object sem identidade própria, comparado por valor, imutável, sem métodos de negócio,
 * apenas dados e comportamento relacionado a esses dados (ex: validação, formatação).
 */

final class DeliveryStatusEvent
{
    public function __construct(
        public readonly string $notificationId,
        public readonly string $externalId, //id no sistema do canal
        public readonly DeliveryStatus $status,
        public readonly string $channel,
        public readonly DateTimeImmutable $occurredAt,
        public readonly ?string $recipient = null,
        public readonly array $raw = [] // Payload original - para auditoria e debug
    ) {
    }
}
