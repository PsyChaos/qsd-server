<?php

declare(strict_types=1);

namespace QSD\Server\Server;

/**
 * Factory for creating server instances.
 * 
 * Automatically selects the best available server:
 * 1. SwooleServer (if Swoole extension is available)
 * 2. PhpBuiltinServer (fallback for development)
 */
class ServerFactory
{
    public static function create(RequestHandler $requestHandler, array $options = []): ServerInterface
    {
        if (extension_loaded('swoole')) {
            return new SwooleServer($requestHandler, $options);
        }

        return new PhpBuiltinServer($requestHandler);
    }

    public static function isSwooleAvailable(): bool
    {
        return extension_loaded('swoole');
    }

    public static function getServerType(): string
    {
        return self::isSwooleAvailable() ? 'Swoole' : 'PHP Built-in';
    }
}
