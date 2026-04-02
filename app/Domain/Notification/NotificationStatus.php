<?php

namespace App\Domain\Notification;


/**
 * O NotificationStatus representa o estado atual de uma notificação.
 * Uma notificação nasce como pending, vira sent quando enviada, ou failed quando falha.
 * Em vez de usar strings soltas pelo código, criamos um objeto que garante que só valores válidos existam.
 */

/**
 * Utilizamos final para garantir que a classe não seja estendida, mantendo a integridade do modelo de domínio.
 * O construtor é privado - as strings 'pending', 'sent' e 'failed' ficam encapsuladas dentro da clase. Se uma dia
 * precisa mudar o valor (ex: 'pending' para 'pendente'), só precisa mudar aqui, sem quebrar o código que usa a classe.
 * O resto do sistema não sabe que mudou.
 */

final class NotificationStatus
{
    private const PENDING = 'pending';
    private const SENT = 'sent';
    private const FAILED = 'failed';

    // No contrutor estou utilizando readonly para garantir que o valor do status não possa ser alterado depois de criado. Isso reforça a imutabilidade do objeto.
    private function __construct(private readonly string $value)
    {}

    // Métodos de fábrica(Factory methods) para criar instâncias de cada status. Isso torna o código mais legível e fácil de usar.
    // São únicos pontos de criação, garantindo que só existam instâncias válidas de NotificationStatus.
    public static function pending(): self
    {
        return new self(self::PENDING);
    }

    // Aqui também é um método de fábrica, mas poderia ser um método de instância, como $notification->markAsSent().
    // A escolha entre os dois depende do estilo de código e da clareza que se deseja alcançar. 
    // Métodos de fábrica são mais explícitos e fáceis de entender, enquanto métodos de instância podem ser mais fluentes e naturais de usar.
    public static function sent(): self
    {
        return new self(self::SENT);
    }

    // Método de fábrica para criar uma instância com o status 'failed'.
    public static function failed(): self
    {
        return new self(self::FAILED);
    }

    /**
     * Esse método existe para recontuir o objeto a partir do banco de dados. Quando PostgreSQL retorna a string por
     * exemplo 'pending', 'sent' ou 'failed', esse método converte a string de volta para um objeto NotificationStatus,
     * garantindo que o código que usa o objeto continue funcionando corretamente, mesmo que os valores internos mudem no futuro.
     * Já a inclusão do default no match é uma medida de segurança para garantir que,
     * se um valor inválido for passado, uma exceção seja lançada, evitando que o sistema entre em um estado inconsistente.
     */
    public static function fromString(string $value): self
    {
        return match ($value) {
            self::PENDING => self::pending(),
            self::SENT => self::sent(),
            self::FAILED => self::failed(),
            default => throw new \InvalidArgumentException(sprintf("Status inválido: [{$value}]")),
        };
    }

    /**
     * Compara dois status pelo valor, não pela referencia do objeto.
     * Isso é importante porque, mesmo que sejam objetos diferentes,
     * se tiverem o mesmo valor, eles são considerados iguais.
     * Essa é a essência do Value Object. Dois objetos com o mesmo valor são iguais, mesmo sendo instâncias diferentes.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Esses métodos de conveniência tornam o código que usa a classe mais legível e expressivo. Em vez de comparar strings diretamente,
     * podemos usar métodos como isPending(), isSent() e isFailed() para verificar o status de uma notificação,
     * o que torna o código mais claro e fácil de entender.
     */
    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public function isSent(): bool
    {
        return $this->value === self::SENT;
    }

    public function isFailed(): bool
    {
        return $this->value === self::FAILED;
    }

    /**
     * O método value() é útil para obter o valor interno do status quando necessário,
     * por exemplo, para armazenar no banco de dados ou para exibir em uma interface de usuário.
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * O método __toString() é implementado para permitir que o objeto seja convertido para uma string de forma fácil e intuitiva.
     * Isso é especialmente útil para depuração, logging ou quando precisamos exibir o status em uma interface de usuário.
     * Ao implementar __toString(), podemos simplesmente usar (string)$notificationStatus para obter a representação em string do status,
     * o que torna o código mais limpo e legível.
     */
    public function __toString(): string
    {
        return $this->value;
    }
}
