<?php

declare(strict_types=1);

namespace QSD\Server\WebSocket;

use QSD\Core\Parser\Parser;
use Swoole\WebSocket\Frame;
use Swoole\WebSocket\Server;
use QSD\Core\Tokenizer\Tokenizer;
use QSD\Core\Parser\AST\QueryNode;
use QSD\Core\Execution\QueryExecutor;
use QSD\Core\Parser\AST\OperationNode;
use QSD\Core\Resource\ResourceRegistry;
use QSD\Core\Execution\DataFetcherInterface;
use QSD\Server\WebSocket\SubscriptionManager;

/**
 * Swoole-based WebSocket server for real-time subscriptions.
 */
class SwooleWebSocketServer implements WebSocketServerInterface
{
    private ?Server $server = null;
    private SubscriptionManager $subscriptionManager;
    private QueryExecutor $queryExecutor;

    public function __construct(
        private ResourceRegistry $resourceRegistry,
        private DataFetcherInterface $dataFetcher
    ) {
        if (!extension_loaded('swoole')) {
            throw new \RuntimeException('Swoole extension is required for WebSocket support');
        }

        $this->subscriptionManager = new SubscriptionManager();
        $this->queryExecutor = new QueryExecutor($resourceRegistry, $dataFetcher);
    }

    public function start(string $host, int $port): void
    {
        $this->server = new Server($host, $port);

        // Configure server
        $this->server->set([
            'worker_num' => 2,
            'heartbeat_check_interval' => 60,
            'heartbeat_idle_time' => 600,
        ]);

        // Handle connection open
        $this->server->on('open', function (Server $server, $request) {
            echo "Client {$request->fd} connected\n";
        });

        // Handle incoming messages
        $this->server->on('message', function (Server $server, Frame $frame) {
            $this->handleMessage($server, $frame);
        });

        // Handle connection close
        $this->server->on('close', function (Server $server, int $fd) {
            echo "Client {$fd} disconnected\n";
            $this->subscriptionManager->unsubscribeAll($fd);
        });

        // Handle worker start (set up timer in worker process)
        $this->server->on('workerStart', function (Server $server, int $workerId) {
            // Start subscription polling timer (every 100ms)
            \Swoole\Timer::tick(100, function () {
                $this->processSubscriptions();
            });
        });

        echo "WebSocket Server started at ws://{$host}:{$port}\n";
        echo "Press Ctrl+C to stop\n\n";

        $this->server->start();
    }

    private function handleMessage(Server $server, Frame $frame): void
    {
        try {
            $message = Message::fromJson($frame->data);

            switch ($message->getType()) {
                case Message::TYPE_SUBSCRIBE:
                    $this->handleSubscribe($server, $frame->fd, $message);
                    break;

                case Message::TYPE_UNSUBSCRIBE:
                    $this->handleUnsubscribe($server, $frame->fd, $message);
                    break;

                case Message::TYPE_QUERY:
                    $this->handleQuery($server, $frame->fd, $message);
                    break;

                case Message::TYPE_PING:
                    $this->sendToClient($frame->fd, Message::pong()->toJson());
                    break;

                default:
                    $error = Message::error("Unknown message type: {$message->getType()}", $message->getId());
                    $this->sendToClient($frame->fd, $error->toJson());
            }
        } catch (\Throwable $e) {
            $error = Message::error($e->getMessage());
            $this->sendToClient($frame->fd, $error->toJson());
        }
    }

    private function handleSubscribe(Server $server, int $fd, Message $message): void
    {
        $payload = $message->getPayload();
        $query = $payload['query'] ?? null;
        $interval = $payload['interval'] ?? 1000;

        if (!$query) {
            $error = Message::error('Missing query in subscribe message', $message->getId());
            $this->sendToClient($fd, $error->toJson());
            return;
        }

        $subscription = $this->subscriptionManager->subscribe($fd, $query, $interval);

        $response = new Message(
            type: 'subscribed',
            id: $message->getId(),
            payload: [
                'subscriptionId' => $subscription->getId(),
                'query' => $query,
                'interval' => $interval,
            ]
        );

        $this->sendToClient($fd, $response->toJson());
    }

    private function handleUnsubscribe(Server $server, int $fd, Message $message): void
    {
        $payload = $message->getPayload();
        $subscriptionId = $payload['subscriptionId'] ?? null;

        if (!$subscriptionId) {
            $error = Message::error('Missing subscriptionId', $message->getId());
            $this->sendToClient($fd, $error->toJson());
            return;
        }

        $success = $this->subscriptionManager->unsubscribe($subscriptionId);

        $response = new Message(
            type: 'unsubscribed',
            id: $message->getId(),
            payload: ['success' => $success]
        );

        $this->sendToClient($fd, $response->toJson());
    }

    private function handleQuery(Server $server, int $fd, Message $message): void
    {
        $payload = $message->getPayload();
        $query = $payload['query'] ?? null;

        if (!$query) {
            $error = Message::error('Missing query', $message->getId());
            $this->sendToClient($fd, $error->toJson());
            return;
        }

        try {
            $result = $this->executeQuery($query);
            $response = Message::data($result);
            $response = new Message(
                type: Message::TYPE_DATA,
                id: $message->getId(),
                payload: $result
            );
            $this->sendToClient($fd, $response->toJson());
        } catch (\Throwable $e) {
            $error = Message::error($e->getMessage(), $message->getId());
            $this->sendToClient($fd, $error->toJson());
        }
    }

    private function processSubscriptions(): void
    {
        $ready = $this->subscriptionManager->getReadySubscriptions();

        foreach ($ready as $subscription) {
            try {
                $result = $this->executeQuery($subscription->getQuery());
                $subscription->markExecuted();

                $message = Message::data($result, $subscription->getId());
                $this->sendToClient($subscription->getClientId(), $message->toJson());
            } catch (\Throwable $e) {
                $error = Message::error($e->getMessage());
                $this->sendToClient($subscription->getClientId(), $error->toJson());
            }
        }
    }

    private function executeQuery(string $queryString): mixed
    {
        // Tokenize
        $tokenizer = new Tokenizer($queryString);
        $tokens = $tokenizer->tokenize();

        // Parse
        $parser = new Parser($tokens);
        $ast = $parser->parse();

        // Wrap in QueryNode if needed
        if ($ast instanceof OperationNode) {
            $ast = new QueryNode([$ast]);
        }

        // Execute
        return $this->queryExecutor->execute($ast, []);
    }

    public function broadcast(string $message): void
    {
        if ($this->server) {
            foreach ($this->server->connections as $fd) {
                $this->server->push($fd, $message);
            }
        }
    }

    public function sendToClient(int $clientId, string $message): void
    {
        if ($this->server && $this->server->isEstablished($clientId)) {
            $this->server->push($clientId, $message);
        }
    }

    public function getClientCount(): int
    {
        return $this->server ? count($this->server->connections) : 0;
    }

    public function isRunning(): bool
    {
        return $this->server !== null;
    }
}
