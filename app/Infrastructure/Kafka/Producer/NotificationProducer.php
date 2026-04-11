<?php

namespace App\Infrastructure\Kafka\Producer;

use App\Domain\Notification\Notification;
use App\Domain\Ports\NotificationProducerPort;
use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\Message;


/**
 * Adapter: implementa o NotificationProducerPort usando o pacotemateusjunges/laravel-kafka
 *
 * SOLID - S: única responsabilidade - publicar notificações no Kafka
 * SOLID - D: implementa o port - o UseCase não conhece esta classe
 *
 * A partition key garante que mensagens de mesmo tenant+canal sempre
 * vão para a mesma partition, preservando a ordem de entrega.
 */
class NotificationProducer implements NotificationProducerPort
{

    /**
     * Public a notificação no tópico do Kafka
     *
     * A Key é formada por tenant_id + channel:
     * -> garante que mensagens do mesmo tenant+canal dempre vão para a mesma partition
     * -> preserva a ordem de entraga por tenant
     */
    public function publish(Notification $notification): void
    {
        /**
         * Partition key: tenant_id:channel
         * ex: "salon_001:sms" -> sempre vai para a mesma partition
         */
        $key = $notification->getTenantId() . ":" . $notification->getChannel()->value;

        $message = new Message(
            topicName: config('kafka.topics.notifications'),
            key: $key,
            body: [
                'notification_id' => $notification->getId(),
                'tenant_id' => $notification->getTenantId(),
                'channel'         => $notification->getChannel()->value,
                'recipient'       => $notification->getRecipient(),
                'message'         => $notification->getMessage(),
                'metadata'        => $notification->metadata(),
                'idempotency_key' => $notification->getIdempotencyKey(),
            ],
        );

        Kafka::publish(config('kafka.brokers'))
            ->onTopic(config('kafka.topics.notifications'))
            ->withMessage($message)
            ->send();
    }
}
