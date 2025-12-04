<?php

declare(strict_types=1);

namespace QSD\Server\Middleware;

use QSD\Server\Server\Request;
use QSD\Server\Server\Response;

/**
 * Middleware pipeline for processing requests.
 * 
 * Executes middleware in order, allowing each to process the request
 * or short-circuit the chain by returning a response.
 */
class MiddlewarePipeline
{
    /** @var array<MiddlewareInterface> */
    private array $middlewares = [];

    /**
     * Add a middleware to the pipeline.
     *
     * @param MiddlewareInterface $middleware Middleware to add
     * @return self For method chaining
     */
    public function add(MiddlewareInterface $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    /**
     * Process the request through the middleware pipeline.
     *
     * @param Request $request The request to process
     * @param callable $handler Final handler if no middleware returns a response
     * @return Response The response
     */
    public function process(Request $request, callable $handler): Response
    {
        $next = $this->createNext($handler);

        // Execute middlewares in reverse order
        foreach (array_reverse($this->middlewares) as $middleware) {
            $next = function (Request $request) use ($middleware, $next): Response {
                $response = $middleware->handle($request, $next);
                
                // If middleware returns null, call next in chain
                if ($response === null) {
                    return $next($request);
                }
                
                return $response;
            };
        }

        return $next($request);
    }

    /**
     * Create the final handler wrapper.
     *
     * @param callable $handler The final handler
     * @return callable The wrapped handler
     */
    private function createNext(callable $handler): callable
    {
        return function (Request $request) use ($handler): Response {
            $result = $handler($request);
            
            // Ensure we always return a Response
            if (!$result instanceof Response) {
                throw new \RuntimeException('Handler must return a Response instance');
            }
            
            return $result;
        };
    }

    /**
     * Get the number of middlewares in the pipeline.
     *
     * @return int Middleware count
     */
    public function count(): int
    {
        return count($this->middlewares);
    }
}
