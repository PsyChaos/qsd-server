<?php

declare(strict_types=1);

namespace QSD\Server\WebSocket;

/**
 * Represents a client subscription to a QSD query.
 */
class Subscription
{
    private int $createdAt;
    private int $lastExecuted;
    private int $executionCount = 0;

    public function __construct(
        private string $id,
        private int $clientId,
        private string $query,
        private int $intervalMs = 1000
    ) {
        $this->createdAt = time();
        $this->lastExecuted = 0;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getClientId(): int
    {
        return $this->clientId;
    }

    public function getQuery(): string
    {
        return $this->query;
    }

    public function getIntervalMs(): int
    {
        return $this->intervalMs;
    }

    public function shouldExecute(): bool
    {
        $now = (int) (microtime(true) * 1000);
        return ($now - $this->lastExecuted) >= $this->intervalMs;
    }

    public function markExecuted(): void
    {
        $this->lastExecuted = (int) (microtime(true) * 1000);
        $this->executionCount++;
    }

    public function getExecutionCount(): int
    {
        return $this->executionCount;
    }

    public function getAge(): int
    {
        return time() - $this->createdAt;
    }
}
