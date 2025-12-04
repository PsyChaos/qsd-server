<?php

declare(strict_types=1);

namespace QSD\Server\Middleware;

use QSD\Server\Server\Request;
use QSD\Server\Server\Response;

/**
 * CORS (Cross-Origin Resource Sharing) middleware.
 * 
 * Handles preflight OPTIONS requests and adds CORS headers to responses.
 */
class CorsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private string $allowOrigin = '*',
        private string $allowMethods = 'GET, POST, PUT, DELETE, OPTIONS',
        private string $allowHeaders = 'Content-Type, Authorization',
        private int $maxAge = 86400
    ) {
    }

    public function handle(Request $request, callable $next): ?Response
    {
        // Handle preflight OPTIONS request
        if ($request->getMethod() === 'OPTIONS') {
            $response = new Response();
            $response->setStatusCode(200);
            $this->addCorsHeaders($response);
            return $response;
        }

        // Process request
        $response = $next($request);

        // Add CORS headers to response
        if ($response instanceof Response) {
            $this->addCorsHeaders($response);
        }

        return $response;
    }

    private function addCorsHeaders(Response $response): void
    {
        $response->setHeader('Access-Control-Allow-Origin', $this->allowOrigin);
        $response->setHeader('Access-Control-Allow-Methods', $this->allowMethods);
        $response->setHeader('Access-Control-Allow-Headers', $this->allowHeaders);
        $response->setHeader('Access-Control-Max-Age', (string) $this->maxAge);
    }
}
