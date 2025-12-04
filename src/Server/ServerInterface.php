<?php

declare(strict_types=1);

namespace QSD\Server\Server;

/**
 * Server interface for different server implementations.
 * 
 * Implementations:
 * - SwooleServer: High-performance async HTTP server
 * - PhpBuiltinServer: Fallback using PHP's built-in server
 */
interface ServerInterface
{
    /**
     * Start the server.
     *
     * @param string $host Server host (e.g., '0.0.0.0', 'localhost')
     * @param int $port Server port (e.g., 8000)
     * @return void
     */
    public function start(string $host, int $port): void;

    /**
     * Stop the server gracefully.
     *
     * @return void
     */
    public function stop(): void;

    /**
     * Reload the server (reload workers without downtime).
     *
     * @return void
     */
    public function reload(): void;

    /**
     * Check if server is running.
     *
     * @return bool True if running
     */
    public function isRunning(): bool;

    /**
     * Get server statistics.
     *
     * @return array<string, mixed> Server stats
     */
    public function getStats(): array;
}
