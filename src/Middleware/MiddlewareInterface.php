<?php

declare(strict_types=1);

namespace QSD\Server\Middleware;

use QSD\Server\Server\Request;
use QSD\Server\Server\Response;

/**
 * Middleware interface for request/response processing.
 * 
 * Middlewares are executed in order before the request reaches the handler.
 * Each middleware can:
 * - Modify the request
 * - Generate a response early (short-circuit)
 * - Pass control to the next middleware
 */
interface MiddlewareInterface
{
    /**
     * Process the request and optionally return a response.
     * 
     * If this method returns null, the next middleware will be called.
     * If it returns a Response, the chain stops and the response is sent.
     *
     * @param Request $request The incoming request
     * @param callable $next The next middleware in the chain
     * @return Response|null Response to send, or null to continue
     */
    public function handle(Request $request, callable $next): ?Response;
}
