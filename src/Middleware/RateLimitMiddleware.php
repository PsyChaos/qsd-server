<?php

declare(strict_types=1);

namespace QSD\Server\Middleware;

use QSD\Server\Server\Request;
use QSD\Server\Server\Response;

/**
 * Rate limiting middleware.
 * 
 * Limits the number of requests per IP address.
 */
class RateLimitMiddleware implements MiddlewareInterface
{
    private array $requests = [];
    private array $blocked = [];

    public function __construct(
        private int $maxRequests = 100,
        private int $windowSeconds = 60,
        private int $blockDurationSeconds = 300
    ) {
    }

    public function handle(Request $request, callable $next): ?Response
    {
        $ip = $this->getClientIp($request);
        $now = time();

        // Check if IP is blocked
        if (isset($this->blocked[$ip]) && $this->blocked[$ip] > $now) {
            $response = new Response();
            return $response->json([
                'error' => 'Too Many Requests',
                'message' => 'Rate limit exceeded. Please try again later.',
                'retry_after' => $this->blocked[$ip] - $now,
            ], 429);
        }

        // Clean old blocked IPs
        if (isset($this->blocked[$ip]) && $this->blocked[$ip] <= $now) {
            unset($this->blocked[$ip]);
        }

        // Initialize request tracking for IP
        if (!isset($this->requests[$ip])) {
            $this->requests[$ip] = [];
        }

        // Clean old requests outside the window
        $this->requests[$ip] = array_filter(
            $this->requests[$ip],
            fn($timestamp) => $timestamp > ($now - $this->windowSeconds)
        );

        // Check rate limit
        if (count($this->requests[$ip]) >= $this->maxRequests) {
            // Block the IP
            $this->blocked[$ip] = $now + $this->blockDurationSeconds;

            $response = new Response();
            return $response->json([
                'error' => 'Too Many Requests',
                'message' => sprintf(
                    'Rate limit of %d requests per %d seconds exceeded',
                    $this->maxRequests,
                    $this->windowSeconds
                ),
                'retry_after' => $this->blockDurationSeconds,
            ], 429);
        }

        // Record this request
        $this->requests[$ip][] = $now;

        // Add rate limit headers
        $response = $next($request);
        
        if ($response instanceof Response) {
            $remaining = max(0, $this->maxRequests - count($this->requests[$ip]));
            $response->setHeader('X-RateLimit-Limit', (string) $this->maxRequests);
            $response->setHeader('X-RateLimit-Remaining', (string) $remaining);
            $response->setHeader('X-RateLimit-Reset', (string) ($now + $this->windowSeconds));
        }

        return $response;
    }

    private function getClientIp(Request $request): string
    {
        $server = $request->getServer();
        
        // Check for X-Forwarded-For header (proxy)
        $headers = $request->getHeaders();
        if (isset($headers['x-forwarded-for'])) {
            $ips = explode(',', $headers['x-forwarded-for']);
            return trim($ips[0]);
        }

        return $server['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
