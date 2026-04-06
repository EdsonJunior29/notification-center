<?php

namespace App\Domain\Ports;

use App\Domain\Notification\Notification;

/**
 * Port de saída: Contrato para publicação de notificações no Kafka.
 * Define o contrato que o produce precisa cumprir.
 *
 * SOLID -> D - o SendNotificationUseCase depende desta abstração, não do NotificationProducer (Que ficará em Infrastructure)
 * diretamente.
 * Se trocar o Kafka por RabbitMQ amanhã, só o adapter muda - o Use Case não sabe que isso aconteceu.
 *
 * SOLID -> I - interface pequena - apenas o que um producer precisa fazer.
 *
 * Design de Arquitetura Hexagonal - esta interface é um port de saída - o domínio declara que precisa
 * publicar mensagens, e a Infrastructure decide como fazer isso (Kafka, RabbitMQ, etc).
 */

interface NotificationProducerPort
{
    /**
     * Publica a notificação no broker de mensagens.
     * O consumer vai ler e processar o envio de forma assíncrona.
     */
    public function publish(Notification $notification): void;
}
