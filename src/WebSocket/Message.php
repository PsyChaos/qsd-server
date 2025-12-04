<?php

declare(strict_types=1);

namespace QSD\Server\WebSocket;

/**
 * WebSocket message for client-server communication.
 * 
 * Message format:
 * {
 *   "type": "subscribe" | "unsubscribe" | "query" | "ping" | "pong",
 *   "id": "unique-message-id",
 *   "payload": {...}
 * }
 */
class Message
{
    public const TYPE_SUBSCRIBE = 'subscribe';
    public const TYPE_UNSUBSCRIBE = 'unsubscribe';
    public const TYPE_QUERY = 'query';
    public const TYPE_DATA = 'data';
    public const TYPE_ERROR = 'error';
    public const TYPE_PING = 'ping';
    public const TYPE_PONG = 'pong';

    public function __construct(
        private string $type,
        private ?string $id = null,
        private mixed $payload = null
    ) {
        $this->id = $id ?? uniqid('msg_', true);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getPayload(): mixed
    {
        return $this->payload;
    }

    public function toJson(): string
    {
        return json_encode([
            'type' => $this->type,
            'id' => $this->id,
            'payload' => $this->payload,
        ]);
    }

    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true);
        
        if (!isset($data['type'])) {
            throw new \InvalidArgumentException('Message must have a type');
        }

        return new self(
            type: $data['type'],
            id: $data['id'] ?? null,
            payload: $data['payload'] ?? null
        );
    }

    public static function subscribe(string $query, ?string $id = null): self
    {
        return new self(
            type: self::TYPE_SUBSCRIBE,
            id: $id,
            payload: ['query' => $query]
        );
    }

    public static function unsubscribe(string $subscriptionId): self
    {
        return new self(
            type: self::TYPE_UNSUBSCRIBE,
            payload: ['subscriptionId' => $subscriptionId]
        );
    }

    public static function query(string $query, ?string $id = null): self
    {
        return new self(
            type: self::TYPE_QUERY,
            id: $id,
            payload: ['query' => $query]
        );
    }

    public static function data(mixed $data, ?string $subscriptionId = null): self
    {
        return new self(
            type: self::TYPE_DATA,
            payload: [
                'data' => $data,
                'subscriptionId' => $subscriptionId,
                'timestamp' => time(),
            ]
        );
    }

    public static function error(string $message, ?string $id = null): self
    {
        return new self(
            type: self::TYPE_ERROR,
            id: $id,
            payload: ['message' => $message]
        );
    }

    public static function ping(): self
    {
        return new self(type: self::TYPE_PING);
    }

    public static function pong(): self
    {
        return new self(type: self::TYPE_PONG);
    }
}
