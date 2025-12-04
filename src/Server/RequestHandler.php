<?php

declare(strict_types=1);

namespace QSD\Server\Server;

use QSD\Core\Execution\DataFetcherInterface;
use QSD\Core\Execution\QueryExecutor;
use QSD\Core\Parser\AST\OperationNode;
use QSD\Core\Parser\AST\QueryNode;
use QSD\Core\Parser\Parser;
use QSD\Core\Resource\ResourceRegistry;
use QSD\Core\Tokenizer\Tokenizer;

/**
 * Handles QSD query requests.
 * 
 * Note: CORS, authentication, rate limiting, and logging are now
 * handled by middleware. This handler focuses only on QSD execution.
 */
class RequestHandler
{
    public function __construct(
        private ResourceRegistry $resourceRegistry,
        private DataFetcherInterface $dataFetcher
    ) {
    }

    public function handle(Request $request): Response
    {
        $response = new Response();

        $path = $request->getPath();

        // Route check
        if ($path !== '/qsd') {
            return $response->json([
                'error' => 'Not found. Use POST /qsd',
            ], 404);
        }

        // Method check
        if ($request->getMethod() !== 'POST') {
            return $response->json([
                'error' => 'Method not allowed. Use POST /qsd',
            ], 405);
        }

        // Parse JSON body
        $data = $request->getJson();
        if ($data === null) {
            return $response->json([
                'error' => 'Invalid JSON in request body',
            ], 400);
        }

        // Query validation
        if (!isset($data['query'])) {
            return $response->json([
                'error' => 'Missing "query" field in request',
            ], 400);
        }

        $query = $data['query'];

        try {
            $startTime = microtime(true);

            // Tokenize
            $tokenizer = new Tokenizer($query);
            $tokens = $tokenizer->tokenize();

            // Parse
            $parser = new Parser($tokens);
            $ast = $parser->parse();

            // Ensure we have a QueryNode
            if ($ast instanceof OperationNode) {
                $queryNode = new QueryNode([$ast]);
            } elseif ($ast instanceof QueryNode) {
                $queryNode = $ast;
            } else {
                throw new \RuntimeException('Parser returned unexpected node type');
            }

            // Execute
            $executor = new QueryExecutor($this->resourceRegistry, $this->dataFetcher);
            $result = $executor->execute($queryNode, []);

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);

            // Success response
            return $response->json([
                'data' => $result,
                'errors' => null,
                'meta' => [
                    'executionTime' => $executionTime . 'ms',
                    'query' => $query,
                ],
            ]);
        } catch (\Throwable $e) {
            // Error response
            return $response->json([
                'data' => null,
                'errors' => [[
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]],
            ], 500);
        }
    }
}
