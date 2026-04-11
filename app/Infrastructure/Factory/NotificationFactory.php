<?php

namespace App\Infrastructure\Factory;

use App\Domain\Exception\ChannelNotAvailableException;
use App\Domain\Exception\ChannelNotRegisteredException;
use App\Domain\Notification\Channel;
use App\Domain\Ports\NotificationChannelPort;
use App\Infrastructure\Channels\EmailChannel;
use App\Infrastructure\Channels\MsTeamsChannel;
use App\Infrastructure\Channels\SlackChannel;
use App\Infrastructure\Channels\SmsChannel;
use InvalidArgumentException;
use RuntimeException;

/**
 * Padrão Factory: Centraliza a criação dos channels
 *
 * SOLID - S: única responsabilidade - resolver qual implementação de canal usar baseado
 *  no Channel enum.
 *
 * SOLID - O: Quando for adicionar novo canal será necessário criar apenas uma nova class e
 *  adicioanar no array.
 *
 * SOLID - D: Dependemos de abstração NotificationChannelPort não de classes
 *  concretas (que são: SlackChannel, EmailChannel, etc)
 */

class NotificationFactory
{
    /**
     * Mapa de canais disponíveis
     * Channel enum -> classe concretas que implementa o port
     */
    private array $channels = [
        'email' => EmailChannel::class,
        'slack' => SlackChannel::class,
        'sms' => SmsChannel::class,
        'msteams' => MsTeamsChannel::class,
    ];

    /**
     * Resolve e retorna o adpter correto para o canal informado
     * Valida se o canal está configurado antes de retornar
     * @throws \InvalidArgumentException se o canal não estiver registrado
     * @throws \RuntimeException se o canal não estiver configurado
     */
    public function make(Channel $channel): NotificationChannelPort
    {
        $class = $this->channels[$channel->value]
            ?? throw ChannelNotRegisteredException::forChannel(
                $channel->value,
                array_keys($this->channels)
            );
        
        $instance = app($class);

        if(!$instance->isAvailable()) {
            throw ChannelNotAvailableException::forChannel($channel->label());
        }

        return $instance;
    }

    /**
     * Registra um novo canal se modificar o código existente
     * Permite extensão via ServiceProvider ou bootstrap
     *
     * Exemplo de uso:
     * $factory->extend('whatsapp', 'WhatsAppChannel::class');
     */
    public function extend(string $channel, string $class): void
    {
        $this->channels[$channel] = $class;
    }
}
