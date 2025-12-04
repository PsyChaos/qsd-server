<?php

declare(strict_types=1);

namespace QSD\Server\Config;

/**
 * Configuration manager for QSD Server.
 */
class Config
{
    private array $config = [];

    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->getDefaults(), $config);
    }

    private function getDefaults(): array
    {
        return [
            'server' => [
                'host' => '0.0.0.0',
                'port' => 8000,
                'workers' => (function_exists('swoole_cpu_num') ? swoole_cpu_num() * 2 : 4),
                'max_coroutines' => 100000,
            ],
            'qsd' => [
                'endpoint' => '/qsd',
            ],
            'cors' => [
                'enabled' => true,
                'origin' => '*',
                'methods' => 'GET, POST, OPTIONS',
                'headers' => 'Content-Type',
            ],
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        $keys = explode('.', $key);
        $config = &$this->config;

        foreach ($keys as $k) {
            if (!isset($config[$k])) {
                $config[$k] = [];
            }
            $config = &$config[$k];
        }

        $config = $value;
    }

    public function all(): array
    {
        return $this->config;
    }

    public static function fromEnv(): self
    {
        $config = [];

        if ($host = getenv('QSD_HOST')) {
            $config['server']['host'] = $host;
        }

        if ($port = getenv('QSD_PORT')) {
            $config['server']['port'] = (int) $port;
        }

        if ($workers = getenv('QSD_WORKERS')) {
            $config['server']['workers'] = (int) $workers;
        }

        return new self($config);
    }
}
