<?php

declare(strict_types=1);

namespace QSD\Server\Server;

/**
 * HTTP Response wrapper.
 */
class Response
{
    private int $statusCode = 200;
    private array $headers = [];
    private string $body = '';

    public function setStatusCode(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function setBody(string $body): self
    {
        $this->body = $body;
        return $this;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function json(array $data, int $statusCode = 200): self
    {
        $this->setStatusCode($statusCode);
        $this->setHeader('Content-Type', 'application/json');
        $this->setBody(json_encode($data, JSON_PRETTY_PRINT));
        return $this;
    }

    public function sendToPhp(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }

    public function sendToSwoole(\Swoole\Http\Response $swooleResponse): void
    {
        $swooleResponse->status($this->statusCode);
        foreach ($this->headers as $name => $value) {
            $swooleResponse->header($name, $value);
        }
        $swooleResponse->end($this->body);
    }
}
