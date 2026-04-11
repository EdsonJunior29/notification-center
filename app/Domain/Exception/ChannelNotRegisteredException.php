<?php

namespace App\Domain\Exception;

use InvalidArgumentException;

/**
 * Lançada quando um canal não está registrado na Factory.
 * Ex: tentar usar 'whatsapp' antes de registrá-lo via extend()
 */
class ChannelNotRegisteredException extends InvalidArgumentException
{
    public static function forChannel(string $channelValue, array $available): self
    {
        return new self(
            "Channel [{$channelValue}] não registrado na factory. " .
            "Disponíveis: " . implode(', ', $available)
        );
    }
}
