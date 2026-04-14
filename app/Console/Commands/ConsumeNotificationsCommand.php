<?php

namespace App\Console\Commands;

use App\Infrastructure\Kafka\Consumer\NotificationConsumer;
use Illuminate\Console\Command;

/**
 * Comando Artisan que inicia o consumer do Kafka
 * Executado pelo container worker em loop infinito
 *
 * Uso: php artisan kafka:consume
 */
class ConsumeNotificationsCommand extends Command
{
    protected $signature   = 'kafka:consume';
    protected $description = 'Inicia o consumer do Kafka para processar notificações';

    public function handle(NotificationConsumer $consumer): void
    {
        $this->info('Worker iniciado. Aguardando mensagens...');
        $consumer->consume();
    }
}
