<?php

declare(strict_types=1);

namespace QSD\Server\WebSocket;

/**
 * WebSocket server interface for real-time subscriptions.
 * 
 * Provides real-time query subscriptions and push notifications.
 */
interface WebSocketServerInterface
{
    /**
     * Start the WebSocket server.
     *
     * @param string $host Server host
     * @param int $port Server port
     * @return void
     */
    public function start(string $host, int $port): void;

    /**
     * Broadcast a message to all connected clients.
     *
     * @param string $message Message to broadcast
     * @return void
     */
    public function broadcast(string $message): void;

    /**
     * Send a message to a specific client.
     *
     * @param int $clientId Client connection ID
     * @param string $message Message to send
     * @return void
     */
    public function sendToClient(int $clientId, string $message): void;

    /**
     * Get connected client count.
     *
     * @return int Number of connected clients
     */
    public function getClientCount(): int;

    /**
     * Check if server is running.
     *
     * @return bool True if running
     */
    public function isRunning(): bool;
}
