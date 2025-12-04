<?php

declare(strict_types=1);

namespace QSD\Server\WebSocket;

/**
 * Manages active subscriptions for WebSocket clients.
 */
class SubscriptionManager
{
    /** @var array<string, Subscription> */
    private array $subscriptions = [];

    /** @var array<int, array<string>> Map of client ID to subscription IDs */
    private array $clientSubscriptions = [];

    /**
     * Create a new subscription.
     *
     * @param int $clientId Client connection ID
     * @param string $query QSD query to subscribe to
     * @param int $intervalMs Polling interval in milliseconds
     * @return Subscription The created subscription
     */
    public function subscribe(int $clientId, string $query, int $intervalMs = 1000): Subscription
    {
        $subscriptionId = uniqid('sub_', true);
        $subscription = new Subscription($subscriptionId, $clientId, $query, $intervalMs);

        $this->subscriptions[$subscriptionId] = $subscription;

        if (!isset($this->clientSubscriptions[$clientId])) {
            $this->clientSubscriptions[$clientId] = [];
        }
        $this->clientSubscriptions[$clientId][] = $subscriptionId;

        return $subscription;
    }

    /**
     * Unsubscribe from a specific subscription.
     *
     * @param string $subscriptionId Subscription ID
     * @return bool True if unsubscribed
     */
    public function unsubscribe(string $subscriptionId): bool
    {
        if (!isset($this->subscriptions[$subscriptionId])) {
            return false;
        }

        $subscription = $this->subscriptions[$subscriptionId];
        $clientId = $subscription->getClientId();

        // Remove from subscriptions
        unset($this->subscriptions[$subscriptionId]);

        // Remove from client subscriptions
        if (isset($this->clientSubscriptions[$clientId])) {
            $this->clientSubscriptions[$clientId] = array_filter(
                $this->clientSubscriptions[$clientId],
                fn($id) => $id !== $subscriptionId
            );
        }

        return true;
    }

    /**
     * Unsubscribe all subscriptions for a client.
     *
     * @param int $clientId Client connection ID
     * @return int Number of subscriptions removed
     */
    public function unsubscribeAll(int $clientId): int
    {
        if (!isset($this->clientSubscriptions[$clientId])) {
            return 0;
        }

        $count = 0;
        foreach ($this->clientSubscriptions[$clientId] as $subscriptionId) {
            if (isset($this->subscriptions[$subscriptionId])) {
                unset($this->subscriptions[$subscriptionId]);
                $count++;
            }
        }

        unset($this->clientSubscriptions[$clientId]);
        return $count;
    }

    /**
     * Get all subscriptions that should be executed now.
     *
     * @return array<Subscription> Subscriptions ready to execute
     */
    public function getReadySubscriptions(): array
    {
        return array_filter(
            $this->subscriptions,
            fn(Subscription $sub) => $sub->shouldExecute()
        );
    }

    /**
     * Get a subscription by ID.
     *
     * @param string $subscriptionId Subscription ID
     * @return Subscription|null The subscription or null
     */
    public function get(string $subscriptionId): ?Subscription
    {
        return $this->subscriptions[$subscriptionId] ?? null;
    }

    /**
     * Get all subscriptions for a client.
     *
     * @param int $clientId Client connection ID
     * @return array<Subscription> Client subscriptions
     */
    public function getByClient(int $clientId): array
    {
        if (!isset($this->clientSubscriptions[$clientId])) {
            return [];
        }

        $subscriptions = [];
        foreach ($this->clientSubscriptions[$clientId] as $subscriptionId) {
            if (isset($this->subscriptions[$subscriptionId])) {
                $subscriptions[] = $this->subscriptions[$subscriptionId];
            }
        }

        return $subscriptions;
    }

    /**
     * Get subscription statistics.
     *
     * @return array<string, mixed> Statistics
     */
    public function getStats(): array
    {
        return [
            'total_subscriptions' => count($this->subscriptions),
            'total_clients' => count($this->clientSubscriptions),
            'avg_subscriptions_per_client' => count($this->subscriptions) / max(1, count($this->clientSubscriptions)),
        ];
    }
}
