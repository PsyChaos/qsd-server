<?php

declare(strict_types=1);

namespace QSD\Server\Server;

/**
 * HTTP Request wrapper.
 */
class Request
{
    public function __construct(
        private string $method,
        private string $uri,
        private array $headers = [],
        private string $body = '',
        private array $query = [],
        private array $server = []
    ) {
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getPath(): string
    {
        return parse_url($this->uri, PHP_URL_PATH) ?? '/';
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getHeader(string $name): ?string
    {
        $name = strtolower($name);
        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $name) {
                return is_array($value) ? implode(', ', $value) : $value;
            }
        }
        return null;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getQuery(): array
    {
        return $this->query;
    }

    public function getServer(): array
    {
        return $this->server;
    }

    public function getJson(): ?array
    {
        $decoded = json_decode($this->body, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    public static function fromGlobals(): self
    {
        return new self(
            method: $_SERVER['REQUEST_METHOD'] ?? 'GET',
            uri: $_SERVER['REQUEST_URI'] ?? '/',
            headers: getallheaders() ?: [],
            body: file_get_contents('php://input') ?: '',
            query: $_GET,
            server: $_SERVER
        );
    }

    public static function fromSwoole(\Swoole\Http\Request $swooleRequest): self
    {
        return new self(
            method: $swooleRequest->server['request_method'] ?? 'GET',
            uri: $swooleRequest->server['request_uri'] ?? '/',
            headers: $swooleRequest->header ?? [],
            body: $swooleRequest->rawContent() ?? '',
            query: $swooleRequest->get ?? [],
            server: $swooleRequest->server ?? []
        );
    }
}
