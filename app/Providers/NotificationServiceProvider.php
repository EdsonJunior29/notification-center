<?php

namespace App\Providers;

use App\Domain\Ports\NotificationProducerPort;
use App\Domain\Ports\NotificationRepositoryPort;
use App\Domain\Ports\StatusProducerPort;
use App\Infrastructure\Kafka\Producer\NotificationProducer;
use App\Infrastructure\Kafka\Producer\StatusProducer;
use App\Infrastructure\Repository\PostgresNotificationRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Liga as abstrações (ports) às implementações concretas (adapters)
 *
 * É aqui que o SOLID -> D se materializa no Laravel.
 * O domínio declara que precisa de uma interface (port),
 * o ServiceProvider diz qual classe concreta entregar.
 *
 * Exemplo:
 * SendNotificationUseCase precisa de NotificationRepositoryPort
 * ->Laravel injeta PostgresNotificationRepository automaticamente
 *
 *
 * Se tocar PostgreSql por MngoDB:
 *  -> MongoNotificationRepository
 *  -> Troca o binding aqui
 *  -> Nenhuma outra classe precisa ser alterada
 */

class NotificationServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Port → Adapter do repositório
        $this->app->bind(
            NotificationRepositoryPort::class,
            PostgresNotificationRepository::class
        );

        // Port → Adapter do producer Kafka
        $this->app->bind(
            NotificationProducerPort::class,
            NotificationProducer::class
        );

        // Port → Adapter do producer de status
        $this->app->bind(
            StatusProducerPort::class,
            StatusProducer::class
        );
    }
}
