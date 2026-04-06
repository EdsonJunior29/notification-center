<?php

namespace App\Domain\Notification;

use DateTimeImmutable;
use DomainException;
use Ramsey\Uuid\Uuid;

/**
 * Entidade : Tem identificador próprio (id), que pode mudar de estado ao longo do tempo, e é mutável.
 * Representa um conceito ou objeto do mundo real, como um usuário, um pedido ou uma notificação.
 * As entidades são identificadas por sua identidade única, e não por seus atributos. Por exemplo,
 * um usuário pode ter o mesmo nome e email que outro usuário, mas ainda assim são entidades distintas porque têm IDs diferentes.
 *
 * SOLID - Single Responsibility Principle (SRP): A entidade deve ter apenas uma responsabilidade,
 * ou seja, deve representar apenas um conceito ou objeto do mundo real.
 * Por exemplo, a entidade "Notificação" deve ser responsável apenas por representar
 * uma notificação, e não por enviar a notificação ou armazenar a notificação no banco de dados.
 *
 * OBS IMPORTANTE: Padrão Rich Domain Model - A entidade conhece suas próprias regras de negócio e
 * pode ter métodos que alteram seu estado. Por exemplo, a
 * entidade "Notificação" pode ter um método "markAsSent()" que altera o status da notificação para "enviada" e define a data de envio.
 */

final class Notification
{
    private DateTimeImmutable  $createdAt;
    private ?DateTimeImmutable $sentAt       = null;
    private ?DateTimeImmutable $failedAt     = null;
    private int                $attempts     = 0;
    private ?string            $errorMessage = null;

    private function __construct(
        private readonly string             $id,
        private readonly string             $tenantId,
        private readonly Channel            $channel,
        private readonly string             $recipient,
        private readonly string             $message,
        private NotificationStatus          $status,
        private readonly string             $idempotencyKey,
        private readonly ?string            $source   = null,
        private readonly ?string            $sourceId = null,
        private readonly array              $metadata = [],
    ) {
        $this->createdAt = new DateTimeImmutable();
    }

    /**
     * Factory method - única forma de criar uma notificação válida.
     * Recebe um NotificationCreateData em vez de múltiplos parâmetros,
     * resolvendo o aviso do Sonar sobre número de parâmetros.
     * Garante que todas notificações nascem com o status "pending" e com a data de criação definida.
     */
    public static function create(NotificationCreateData $data): self
    {
        return new self(
            id:             Uuid::uuid4()->toString(),
            tenantId:       $data->tenantId,
            channel:        $data->channel,
            recipient:      $data->recipient,
            message:        $data->message,
            status:         NotificationStatus::pending(),
            idempotencyKey: $data->idempotencyKey,
            source:         $data->source,
            sourceId:       $data->sourceId,
            metadata:       $data->metadata,
        );
    }

    /**
     * Método de reconstituição - usado para criar uma instância de notificação a partir de dados persistidos (por exemplo, do banco de dados).
     * Recebe um NotificationReconstituteData em vez de múltiplos parâmetros,
     * resolvendo o aviso do Sonar sobre número de parâmetros.
     * Garante que a notificação seja reconstituída com todos os seus atributos, incluindo o status, data de criação,
     * data de envio, data de falha, número de tentativas e mensagem de erro.
     *
     * Diferente do método "create", o método "reconstitute" permite criar uma notificação com
     * um status específico (por exemplo, "sent" ou "failed") e com as datas de envio e falha definidas,
     * o que é essencial para a correta reconstituição do estado da notificação a partir dos dados persistidos.
     */
    public static function reconstitute(NotificationReconstituteData $data): self
    {
        $instance               = new self(
            id:             $data->id,
            tenantId:       $data->tenantId,
            channel:        $data->channel,
            recipient:      $data->recipient,
            message:        $data->message,
            status:         $data->status,
            idempotencyKey: $data->idempotencyKey,
            source:         $data->source,
            sourceId:       $data->sourceId,
            metadata:       $data->metadata,
        );
        $instance->attempts     = $data->attempts;
        $instance->errorMessage = $data->errorMessage;

        return $instance;
    }

    /**
     * Método de negócio - marca a notificação como enviada, definindo o status para "sent" e a data de envio para o momento atual.
     * Lança uma exceção se a notificação não estiver no status "pending", garantindo que apenas notificações pendentes possam ser marcadas como enviadas.
     * Regra de negócio: só muda para sent se estiver pending
     */
    public function markAsSent(): void
    {
        if (!$this->status->isPending()) {
            throw new DomainException(
                "Notificação {$this->id} não pode ser marcada como enviada — status atual: {$this->status}"
            );
        }

        $this->status  = NotificationStatus::sent();
        $this->sentAt  = new DateTimeImmutable();
        $this->attempts++;
    }

    /**
     * Método de negócio - marca a notificação como falhada, definindo o status para "failed", a data de falha para o
     * momento atual, a mensagem de erro e incrementando o número de tentativas.
     * Regra de negócio: só muda para failed se estiver pending ou sent (tentativa de reenvio)
     */
    public function markAsFailed(string $errorMessage): void
    {
        if (!$this->status->isPending() && !$this->status->isSent()) {
            throw new DomainException(
                "Notificação {$this->id} não pode ser marcada como falhada — status atual: {$this->status}"
            );
        }

        $this->status       = NotificationStatus::failed();
        $this->failedAt     = new DateTimeImmutable();
        $this->errorMessage = $errorMessage;
        $this->attempts++;
    }

    /**
     * Método de negócio - verifica se a notificação pode ser reprocessada, ou seja, se o número de tentativas é menor que o máximo permitido
     * e se o status da notificação é "failed". Regra de negócio: só pode ser reprocessada se tiver falhado e não tiver atingido o número máximo de tentativas.
     */
    public function canRetry(int $maxAttempts = 3): bool
    {
        return $this->attempts < $maxAttempts && $this->status->isFailed();
    }

    /**
     * Retorna os timestamps da notificação agrupados em um array.
     * Agrupa createdAt, sentAt e failedAt em um único método,
     * reduzindo o número total de métodos da classe (resolve aviso do Sonar).
     *
     * @return array{createdAt: DateTimeImmutable, sentAt: ?DateTimeImmutable, failedAt: ?DateTimeImmutable}
     */
    public function timestamps(): array
    {
        return [
            'createdAt' => $this->createdAt,
            'sentAt'    => $this->sentAt,
            'failedAt'  => $this->failedAt,
        ];
    }

    /**
     * Retorna a origem da notificação agrupada em um array.
     * Agrupa source e sourceId em um único método,
     * reduzindo o número total de métodos da classe (resolve aviso do Sonar).
     *
     * @return array{source: ?string, sourceId: ?string}
     */
    public function origin(): array
    {
        return [
            'source'   => $this->source,
            'sourceId' => $this->sourceId,
        ];
    }

    /**
     * Getters - Somente para leitura.
     */
    public function getId(): string             { return $this->id; }
    public function getTenantId(): string       { return $this->tenantId; }
    public function getChannel(): Channel       { return $this->channel; }
    public function getRecipient(): string      { return $this->recipient; }
    public function getMessage(): string        { return $this->message; }
    public function getStatus(): NotificationStatus { return $this->status; }
    public function getIdempotencyKey(): string { return $this->idempotencyKey; }
    public function getAttempts(): int          { return $this->attempts; }
    public function errorMessage(): ?string     { return $this->errorMessage; }
    public function metadata(): array           { return $this->metadata; }
}
