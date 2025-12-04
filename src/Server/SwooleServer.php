<?php

declare(strict_types=1);

namespace QSD\Server\Server;

use Swoole\Http\Server;

/**
 * Swoole-based HTTP server implementation.
 * 
 * Features:
 * - Async/event-driven architecture
 * - Worker process management
 * - Zero-downtime reload
 * - High performance (10k+ requests/sec)
 */
class SwooleServer implements ServerInterface
{
    private ?Server $server = null;
    private string $pidFile = '/tmp/qsd-server.pid';

    public function __construct(
        private RequestHandler $requestHandler,
        private array $options = []
    ) {
        if (!extension_loaded('swoole')) {
            throw new \RuntimeException('Swoole extension is not installed');
        }
    }

    public function start(string $host, int $port): void
    {
        if ($this->isRunning()) {
            throw new \RuntimeException('Server is already running');
        }

        $this->server = new Server($host, $port);

        // Configure Swoole options
        $this->server->set(array_merge([
            'worker_num' => swoole_cpu_num() * 2,
            'daemonize' => false,
            'log_level' => SWOOLE_LOG_INFO,
            'pid_file' => $this->pidFile,
            'enable_coroutine' => true,
            'max_coroutine' => 100000,
        ], $this->options));

        // Handle requests
        $this->server->on('request', function (
            \Swoole\Http\Request $swooleRequest,
            \Swoole\Http\Response $swooleResponse
        ) {
            try {
                $request = Request::fromSwoole($swooleRequest);
                $response = $this->requestHandler->handle($request);
                $response->sendToSwoole($swooleResponse);
            } catch (\Throwable $e) {
                $swooleResponse->status(500);
                $swooleResponse->header('Content-Type', 'application/json');
                $swooleResponse->end(json_encode([
                    'error' => 'Internal server error',
                    'message' => $e->getMessage(),
                ]));
            }
        });

        // Server start callback
        $this->server->on('start', function (Server $server) use ($host, $port) {
            echo "QSD Server started at http://{$host}:{$port}\n";
            echo "Press Ctrl+C to stop\n";
        });

        // Worker start callback
        $this->server->on('workerStart', function (Server $server, int $workerId) {
            echo "Worker #{$workerId} started\n";
        });

        // Start the server
        $this->server->start();
    }

    public function stop(): void
    {
        if (!$this->isRunning()) {
            throw new \RuntimeException('Server is not running');
        }

        $pid = (int) file_get_contents($this->pidFile);
        if ($pid > 0) {
            posix_kill($pid, SIGTERM);
            unlink($this->pidFile);
            echo "Server stopped\n";
        }
    }

    public function reload(): void
    {
        if (!$this->isRunning()) {
            throw new \RuntimeException('Server is not running');
        }

        $pid = (int) file_get_contents($this->pidFile);
        if ($pid > 0) {
            posix_kill($pid, SIGUSR1);
            echo "Server reloaded (workers restarted)\n";
        }
    }

    public function isRunning(): bool
    {
        if (!file_exists($this->pidFile)) {
            return false;
        }

        $pid = (int) file_get_contents($this->pidFile);
        return $pid > 0 && posix_kill($pid, 0);
    }

    public function getStats(): array
    {
        if ($this->server === null) {
            return [];
        }

        return $this->server->stats();
    }
}
