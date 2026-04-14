<?php

namespace App\Infrastructure\Webhooks;

use App\Domain\Ports\WebhookProcessorPort;
use App\Infrastructure\Webhooks\Processors\EmailWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\MsTeamsWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\SlackWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\SmsWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\TelegramWebhookProcessor;
use App\Infrastructure\Webhooks\Processors\WhatsAppWebhookProcessor;

/**
 * Padrão Factory: centraliza a criação dos webhook processors
 *
 * SOLID → S: única responsabilidade — resolver qual processor
 *  usar baseado no canal informado na URL
 *
 * SOLID → O: novo canal = nova classe + nova entry no map
 *  sem tocar em nenhum código existente
 *
 * SOLID → D: o WebhookController depende desta factory,
 *  não dos processors concretos diretamente
 *
 */
class WebhookProcessorFactory
{
     /**
     * Mapa de canais → processors
     * Canal da URL → classe concreta que implementa WebhookProcessorPort
     */
    private array $processors = [
        'whatsapp' => WhatsAppWebhookProcessor::class,
        'telegram' => TelegramWebhookProcessor::class,
        'sms'      => SmsWebhookProcessor::class,
        'slack'    => SlackWebhookProcessor::class,
        'msteams'  => MsTeamsWebhookProcessor::class,
        'email'    => EmailWebhookProcessor::class,
    ];

    /**
     * Resolve e retorna o processor correto para o canal informado
     *
     * @throws \InvalidArgumentException se o canal não estiver registrado
     */
    public function make(string $channel): WebhookProcessorPort
    {
        $class = $this->processors[$channel]
            ?? throw new \InvalidArgumentException(
                "Webhook processor para [{$channel}] não existe. " .
                "Disponíveis: " . implode(', ', array_keys($this->processors))
            );
        
        return app($class);
    }

    /**
     * Registra novo processor sem modificar o código existente
     * SOLID → O: extensão sem modificação
     */
    public function extend(string $channel, string $processorClass): void
    {
        $this->processors[$channel] = $processorClass;
    }
}
