<?php

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Lançada quando um canal está registrado ns Factory
 * mas não está configurado corretamente no ambiente.
 * Ex: SlackChannel sem webhook_url no .env
 */
class ChannelNotAvailableException extends RuntimeException
{
    public static function forChannel(string $channelLabel): self
    {
        return new self(
            "Channel [{$channelLabel}] não está configurado corretamente. " .
            "Verifique as variáveis de ambiente."
        );
    }
}
