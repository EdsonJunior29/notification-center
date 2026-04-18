<?php

namespace App\Infrastructure\Kafka\Consumer;

use App\Domain\Ports\NotificationRepositoryPort;
use App\Infrastructure\Factory\NotificationFactory;
use Illuminate\Support\Facades\Log;
use Junges\Kafka\Contracts\ConsumerMessage;
use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\Message;

/**
 * Consumer: lê messagens do tópico notifications e processa o envio
 *
 * SOLID -> S : única responsabilidade - orquestrar leitura e dispatch
 * Não sabe como enviar (Responsabilidade do Channel via Factory)
 * Não sabe como persistir (Responsabilidade do Repository)
 *
 * Fluxo:
 * 1° -> Lê a mensagem do Kafka
 * 2° Busca a notificação no banco pelo notification_id
 * 3° Resolve o canal via Factory
 * 4° Envia a notificação
 * 5° Atualiza o status no banco
 * 6° Se falhar 3x -> envia para DLQ
 */

class NotificationConsumer
{
    public function __construct(
        private readonly NotificationFactory $factory,
        private readonly NotificationRepositoryPort $repository
    )
    { }


    /**
     * Inicia o loop de consumo do Kafka
     * Chamado pelo comando Artisan kafka:consume
     */
    public function consume(): void
    {
        //Log::info('[Kafka] Consumer iniciado', [
        //    'topic'  => config('kafka.topics.notifications'),
        //    'group'  => config('kafka.groups.notifications'),
        //    'broker' => config('kafka.brokers'),
        //]);

        Kafka::consumer(
            topics:  [config('kafka.topics.notifications')],
            groupId: config('kafka.groups.notifications'),
            brokers: config('kafka.brokers'),
        )
            ->withAutoCommit()
            ->withHandler(function (ConsumerMessage $message) {
                //Log::info('[Kafka] Mensagem recebida do tópico', [
                //    'body' => $message->getBody(),
                //    'key'  => $message->getKey(),
                //]);
                $this->handle($message);
            })
            ->build()
            ->consume();
    }

    /**
     * Processa uma mensagem recebida do kafka
     * Busca a notificação, resolve o canal e tenta enviar
     */
    private function handle(ConsumerMessage $message): void
    {
        $payload = $message->getBody();

        Log::info('Processando notificação', [
            'notification_id' => $payload['notification_id'],
            'channel'         => $payload['channel'],
            'tenant_id'       => $payload['tenant_id'],
        ]);

        $notification = $this->repository->findById($payload['notification_id']);

        if (!$notification) {
            Log::error('Notificação não encontrada', [
                'notification_id' => $payload['notification_id'],
            ]);
            return; // ← early return — para aqui se não encontrar
        }

        try {
            $channel = $this->factory->make($notification->getChannel());
            $success = $channel->send($notification);

            if (!$success) {
                $notification->markAsFailed('Canal retornou falha no envio');
                $this->repository->updateStatus($notification);

                if (!$notification->canRetry()) {
                    $this->sendToDlq($message);
                }
                return; // ← early return — para aqui se falhou
            }

            $notification->markAsSent();

        } catch (\Exception $e) {
            $notification->markAsFailed($e->getMessage());

            Log::error('Erro ao processar notificação', [
                'notification_id' => $notification->getId(),
                'error'           => $e->getMessage(),
            ]);

            $this->repository->updateStatus($notification);

            if (!$notification->canRetry()) {
                $this->sendToDlq($message);
            }
            return; // ← early return — para aqui se teve exceção
        }

        // Só chega aqui se enviou com sucesso
        $this->repository->updateStatus($notification);
    }

    /**
     * Envia mensagem para a Dead Letter Queue
     * Chamado quando a notificação falhou todas as tentativas
     */
    private function sendToDlq(ConsumerMessage $message): void
    {
        Kafka::publish(config('kafka.brokers'))
        ->onTopic(config('kafka.topics.dlq'))
        ->withMessage(new Message(
            topicName: config('kafka.topics.dlq'),
            body:      $message->getBody(),
            key:       $message->getKey(),
        ))
        ->send();

        Log::warning('Mensagem enviada para DLQ', [
            'payload' => $message->getBody(),
        ]);
    }
}
