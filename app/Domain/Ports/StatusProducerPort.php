<?php

namespace App\Domain\Ports;

use App\Domain\Webhook\DeliveryStatusEvent;

/**
 * Port de saída — contrato para publicar eventos de status de entrega.
 * Desacopla o Use Case da implementação concreta (Kafka, SQS, etc).
 */
interface StatusProducerPort
{
    public function publish(DeliveryStatusEvent $event): void;
}
