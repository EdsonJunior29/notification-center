<?php

namespace App\Infrastructure\Kafka\Producer;

use App\Domain\Ports\StatusProducerPort;
use App\Domain\Webhook\DeliveryStatusEvent;
use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\Message;

/**
 * Adapter: publica eventos de status de entrega no Kafka
 *
 * SOLID -> S: única responsabilidade - publica status de entrega
 *
 * Outros sistemas (salon-api, clinic-api po exemplo) consomem deste tópico
 * para saber se suas notificações foram entregues ou lidas.
 *
 * Ex: WhatsApp confirma leitura → publica aqui
 *     Salão consome → sabe que promoção foi lida pelo cliente.
 */
class StatusProducer implements StatusProducerPort
{
    /**
     * Publica o evento de status de entrega no tópico notifications.status
     *
     * A Key é o notification_id - garante que eventos do mesmo
     * notification sempre vão para a mesma partition.
     */
    public function publish(DeliveryStatusEvent $event): void
    {
        $message = new Message(
            topicName: config('kafka.topics.status'),
            key: $event->notificationId,
            body: [
                'notification_id' => $event->notificationId,
                'external_id'     => $event->externalId,
                'status'          => $event->status->value,
                'channel'         => $event->channel,
                'occurred_at'     => $event->occurredAt->format('c'),
                'recipient'       => $event->recipient,
            ],
        );

        Kafka::publish(config('kafka.brokers'))
            ->onTopic(config('kafka.topics.status'))
            ->withMessage($message)
            ->send();
    }
}
