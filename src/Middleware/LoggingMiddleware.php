<?php

declare(strict_types=1);

namespace QSD\Server\Middleware;

use QSD\Server\Server\Request;
use QSD\Server\Server\Response;

/**
 * Logging middleware.
 * 
 * Logs request/response information.
 */
class LoggingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ?string $logFile = null,
        private bool $logHeaders = false
    ) {
        if ($this->logFile === null) {
            $this->logFile = sys_get_temp_dir() . '/qsd-server.log';
        }
    }

    public function handle(Request $request, callable $next): ?Response
    {
        $startTime = microtime(true);

        // Log request
        $this->logRequest($request);

        // Process request
        $response = $next($request);

        // Log response
        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $this->logResponse($request, $response, $duration);

        return $response;
    }

    private function logRequest(Request $request): void
    {
        $log = sprintf(
            "[%s] %s %s",
            date('Y-m-d H:i:s'),
            $request->getMethod(),
            $request->getPath()
        );

        if ($this->logHeaders) {
            $headers = json_encode($request->getHeaders());
            $log .= " | Headers: $headers";
        }

        $this->write($log);
    }

    private function logResponse(Request $request, ?Response $response, float $duration): void
    {
        $statusCode = $response ? $response->getStatusCode() : 500;
        
        $log = sprintf(
            "[%s] %s %s -> %d (%.2fms)",
            date('Y-m-d H:i:s'),
            $request->getMethod(),
            $request->getPath(),
            $statusCode,
            $duration
        );

        $this->write($log);
    }

    private function write(string $message): void
    {
        @file_put_contents(
            $this->logFile,
            $message . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    public function getLogFile(): string
    {
        return $this->logFile;
    }
}
