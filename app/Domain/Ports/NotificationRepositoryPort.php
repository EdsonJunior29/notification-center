<?php

namespace App\Domain\Ports;

use App\Domain\Notification\Notification;
use DateTimeImmutable;

/**
 * Port de saída - Contrato para persistência de notificações.
 * Define os métodos que o repositório precisa implementar para salvar, atualizar e recuperar notificações.
 *
 * SOLID -> S - Single Responsibility Principle: Este contrato tem uma única responsabilidade,
 *  que é definir as operações relacionadas à persistência de notificações. Ele não se preocupa com a lógica de negócios ou outras funcionalidades do sistema.
 *
 *  SOLID -> O - Open/Closed Principle: Este contrato está aberto para extensão, permitindo que novas funcionalidades
 *  sejam adicionadas sem modificar o código existente. Por exemplo, se no futuro for necessário adicionar um método para buscar notificações por status, isso pode ser feito sem alterar os métodos já definidos.
 *
 * SOLID -> L - Liskov Substitution Principle: Qualquer implementação deste contrato deve ser substituível por outra sem afetar o
 * comportamento do sistema. Isso garante que diferentes implementações do repositório possam ser usadas de forma intercambiável.
 *
 * SOLID -> I -> Interface Segregation Principle: Este contrato é específico para operações relacionadas
 *  a notificações, evitando a necessidade de implementar métodos que não são relevantes para essa funcionalidade.
 *
 * SOLID -> D - Dependency Inversion Principle: Este contrato depende de abstrações (interfaces)
 *  e não de implementações concretas, permitindo que a implementação do repositório possa ser facilmente substituída sem afetar o restante do sistema.
 *
 * Design de Arquitetura Hexagonal: esta interface é um port de saída — O domínio depende dela, e a Infrastructure implementa com PostgreSQL.
 * Se trocar o banco amanhã, só o adapter muda — o domínio não sabe.
 */

interface NotificationRepositoryPort
{
    /**
     * Método save
     * Salva uma nova notificação no banco com status pending.
     * Chamado pelo SendNotificationUseCase antes de publicar no Kafka.
     */
    public function save (Notification $notification): void;

    /**
     * Método updateStatus
     * Atualiza o status da notificação após tentativa de envio.
     * Chamado pelo consumer após processar a mensagem do Kafka.
     */
    public function updateStatus (Notification $notification): void;

    /**
     * Método updateDeliveryStatus
     * Atualiza o status de entrega vindo do webhook do canal externo.
     * Ex: WhatsApp confirma que a mensagem foi lida.
     */
    public function updateDeliveryStatus (
        string $notificationId,
        string $status,
        string $externalId,
        DateTimeImmutable $occurredAt
    ) : void;

    /**
     * Método findById
     * Busca uma notificação pelo ID.
     * Retorna null se não encontrar.
     */
    public function findById (string $notificationId): ?Notification;

    /**
     * Método findByIdempotencyKey
     * Busca uma notificação pela chave de idempotência.
     * Usado para evitar processamento duplicado.
     * Retorna null se não encontrar.
     */
    public function findByIdempotencyKey (string $key): ?Notification;
}
