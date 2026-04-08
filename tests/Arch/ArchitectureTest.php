<?php

describe('Arquitetura Hexagonal', function () {

    $domain = 'App\Domain';

    /**
     * Regra 1: Domain não depende do Laravel
     *
     * O Domain é o coração do sistema — deve ser puro PHP, sem nenhuma
     * dependência do framework. Isso garante que:
     * - Os testes do Domain rodam sem subir o Laravel (rápidos e isolados)
     * - O Domain pode ser reutilizado em outros frameworks se necessário
     *
     * Se alguém colocar "use Illuminate\..." dentro de app/Domain/, este teste quebra.
     * Exemplo de violação:
     * use Illuminate\Support\Facades\DB; // ❌ não permitido no Domain
     */
    arch('Domain não depende do Laravel')
        ->expect($domain)
        ->not->toUse('Illuminate');

    /**
     * Regra 2: Domain não conhece Infrastructure
     *
     * O Domain não pode importar nada da Infrastructure (Kafka, PostgreSQL,
     * Slack, SMS, etc). Ele só conhece as interfaces (Ports) que definem
     * os contratos — não as implementações concretas.
     *
     * A dependência só flui para dentro:
     * Infrastructure → Application → Domain
     *
     * Exemplo de violação:
     * use App\Infrastructure\Channels\SlackChannel; // ❌ não permitido no Domain
     */
    arch('Domain não conhece Infrastructure')
        ->expect($domain)
        ->not->toUse('App\Infrastructure');

    /**
     * Regra 3: Domain não conhece Application
     *
     * O Domain também não pode importar Use Cases ou DTOs da camada Application.
     * A regra é clara: as dependências só apontam para dentro — nunca para fora.
     *
     * Exemplo de violação:
     * use App\Application\UseCases\SendNotificationUseCase; // ❌ não permitido no Domain
     */
    arch('Domain não conhece Application')
        ->expect($domain)
        ->not->toUse('App\Application');

    /**
     * Regra 4: Application não conhece Infrastructure
     *
     * Os Use Cases não podem importar classes concretas da Infrastructure.
     * Eles dependem apenas das interfaces (Ports) — nunca das implementações.
     *
     * É exatamente por isso que criamos o NotificationProducerPort:
     * o Use Case depende da abstração, não do NotificationProducer (Kafka).
     * Se trocar Kafka por RabbitMQ amanhã, o Use Case não muda nada.
     *
     * Exemplo de violação:
     * use App\Infrastructure\Kafka\Producer\NotificationProducer; // ❌ não permitido na Application
     */
    arch('Application não conhece Infrastructure')
        ->expect('App\Application')
        ->not->toUse('App\Infrastructure');

    /**
     * Regra 5: Entidades do Domain são final
     *
     * A entidade Notification é declarada "final" — ninguém pode estendê-la.
     * Isso protege as regras de negócio contra heranças indevidas.
     *
     * Se alguém criar uma subclasse para burlar as regras (ex: remover a
     * validação do markAsSent), este teste quebra imediatamente.
     *
     * Exemplo de violação:
     * class FakeNotification extends Notification // ❌ não permitido
     */
    arch('Entidades do Domain são final')
        ->expect('App\Domain\Notification\Notification')
        ->toBeFinal();

});
