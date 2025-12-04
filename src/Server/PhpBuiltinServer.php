<?php

declare(strict_types=1);

namespace QSD\Server\Server;

/**
 * PHP built-in server implementation (development fallback).
 * 
 * Features:
 * - No external dependencies
 * - Easy setup for development
 * - Single-threaded (not for production)
 */
class PhpBuiltinServer implements ServerInterface
{
    private ?int $pid = null;
    private string $pidFile = '/tmp/qsd-builtin-server.pid';
    private string $routerFile;
    private string $projectRoot;

    public function __construct(
        private RequestHandler $requestHandler
    ) {
        // Determine project root (where vendor/ is located)
        $this->projectRoot = dirname(__DIR__, 2);
        
        // Create router file for built-in server
        $this->routerFile = $this->projectRoot . '/public/router.php';
        $this->createRouterFile();
    }

    private function createRouterFile(): void
    {
        $autoloadPath = $this->projectRoot . '/vendor/autoload.php';
        
        $code = <<<'EOFROUTER'
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Resources\UserResource;
use QSD\Core\Resource\ResourceRegistry;
use QSD\Server\Server\MemoryDataFetcher;
use QSD\Server\Server\Request;
use QSD\Server\Server\RequestHandler;

// Initialize QSD components
$resourceRegistry = new ResourceRegistry();
$userResource = new UserResource();
$resourceRegistry->register($userResource->toResource());

$dataFetcher = new MemoryDataFetcher();
$requestHandler = new RequestHandler($resourceRegistry, $dataFetcher);

// Handle request
$request = Request::fromGlobals();
$response = $requestHandler->handle($request);
$response->sendToPhp();
EOFROUTER;

        @mkdir(dirname($this->routerFile), 0755, true);
        file_put_contents($this->routerFile, $code);
    }

    public function start(string $host, int $port): void
    {
        if ($this->isRunning()) {
            throw new \RuntimeException('Server is already running');
        }
        
        echo "QSD Server started at http://{$host}:{$port} (PHP Built-in)\n";
        echo "⚠️  Development mode - not for production use\n";
        echo "Press Ctrl+C to stop\n\n";

        // Start built-in server in foreground
        $command = sprintf(
            'php8.2 -S %s:%d -t %s %s',
            $host,
            $port,
            $this->projectRoot . '/public',
            $this->routerFile
        );

        passthru($command, $exitCode);
    }

    public function stop(): void
    {
        if (!$this->isRunning()) {
            throw new \RuntimeException('Server is not running');
        }

        if ($this->pid !== null) {
            posix_kill($this->pid, SIGTERM);
            unlink($this->pidFile);
            echo "Server stopped\n";
        }
    }

    public function reload(): void
    {
        echo "⚠️  Reload not supported in PHP built-in server\n";
        echo "   Please stop and start the server manually\n";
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
        return [
            'type' => 'PHP Built-in Server',
            'note' => 'Stats not available for built-in server',
        ];
    }
}
