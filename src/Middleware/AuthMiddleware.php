<?php

declare(strict_types=1);

namespace QSD\Server\Middleware;

use QSD\Server\Server\Request;
use QSD\Server\Server\Response;

/**
 * Authentication middleware.
 * 
 * Validates Bearer tokens and API keys.
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ?string $apiKey = null,
        private bool $required = false
    ) {
    }

    public function handle(Request $request, callable $next): ?Response
    {
        // Skip OPTIONS requests
        if ($request->getMethod() === 'OPTIONS') {
            return $next($request);
        }

        $authorized = false;

        // Check Authorization header
        $authHeader = $request->getHeader('Authorization');
        if ($authHeader) {
            if (str_starts_with($authHeader, 'Bearer ')) {
                $token = substr($authHeader, 7);
                $authorized = $this->validateToken($token);
            } elseif ($this->apiKey && $authHeader === 'Bearer ' . $this->apiKey) {
                $authorized = true;
            }
        }

        // Check X-API-Key header
        $apiKeyHeader = $request->getHeader('X-API-Key');
        if ($apiKeyHeader && $this->apiKey && $apiKeyHeader === $this->apiKey) {
            $authorized = true;
        }

        // If auth is required and user is not authorized, return 401
        if ($this->required && !$authorized) {
            $response = new Response();
            return $response->json([
                'error' => 'Unauthorized',
                'message' => 'Valid authentication token required',
            ], 401);
        }

        // Continue to next middleware
        return $next($request);
    }

    private function validateToken(string $token): bool
    {
        // Simple token validation (extend for JWT, etc.)
        if ($this->apiKey) {
            return $token === $this->apiKey;
        }

        // If no API key configured, accept any token (dev mode)
        return strlen($token) > 10;
    }
}
