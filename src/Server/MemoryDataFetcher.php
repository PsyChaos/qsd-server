<?php

declare(strict_types=1);

namespace QSD\Server\Server;

use QSD\Core\Execution\DataFetcherInterface;
use QSD\Core\Resource\Resource;

/**
 * In-memory data fetcher for demo purposes.
 * 
 * In production, replace with:
 * - EloquentDataFetcher (Laravel)
 * - DoctrineDataFetcher (Doctrine ORM)
 * - PDODataFetcher (raw SQL)
 */
class MemoryDataFetcher implements DataFetcherInterface
{
    private array $data = [];
    private bool $transaction = false;

    public function __construct()
    {
        // Mock user data
        $this->data['User'] = [
            1 => ['id' => 1, 'name' => 'Alice', 'email' => 'alice@example.com', 'role' => 'admin', 'created_at' => '2024-01-01'],
            2 => ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.com', 'role' => 'user', 'created_at' => '2024-01-02'],
            3 => ['id' => 3, 'name' => 'Charlie', 'email' => 'charlie@example.com', 'role' => 'user', 'created_at' => '2024-01-03'],
        ];
    }

    public function findById(Resource $resource, mixed $id, array $fields = []): ?array
    {
        $data = $this->data[$resource->getName()][$id] ?? null;
        if ($data === null) {
            return null;
        }
        
        if (!empty($fields)) {
            return array_intersect_key($data, array_flip($fields));
        }
        
        return $data;
    }

    public function findMany(Resource $resource, array $where = [], array $fields = [], ?int $limit = null, int $offset = 0, array $orderBy = []): array
    {
        $data = $this->data[$resource->getName()] ?? [];
        
        // Apply filters
        if (!empty($where)) {
            $data = array_filter($data, function($item) use ($where) {
                foreach ($where as $key => $value) {
                    if (!isset($item[$key]) || $item[$key] !== $value) {
                        return false;
                    }
                }
                return true;
            });
        }
        
        // Apply limit/offset
        $data = array_slice($data, $offset, $limit);
        
        // Apply field selection
        if (!empty($fields)) {
            $data = array_map(fn($item) => array_intersect_key($item, array_flip($fields)), $data);
        }
        
        return array_values($data);
    }

    public function count(Resource $resource, array $where = []): int
    {
        $data = $this->data[$resource->getName()] ?? [];
        
        if (empty($where)) {
            return count($data);
        }
        
        return count(array_filter($data, function($item) use ($where) {
            foreach ($where as $key => $value) {
                if (!isset($item[$key]) || $item[$key] !== $value) {
                    return false;
                }
            }
            return true;
        }));
    }

    public function create(Resource $resource, array $data): array
    {
        $id = count($this->data[$resource->getName()] ?? []) + 1;
        $data['id'] = $id;
        $this->data[$resource->getName()][$id] = $data;
        return $data;
    }

    public function update(Resource $resource, mixed $id, array $data): ?array
    {
        if (!isset($this->data[$resource->getName()][$id])) {
            return null;
        }
        
        $this->data[$resource->getName()][$id] = array_merge(
            $this->data[$resource->getName()][$id],
            $data
        );
        
        return $this->data[$resource->getName()][$id];
    }

    public function delete(Resource $resource, mixed $id): bool
    {
        if (!isset($this->data[$resource->getName()][$id])) {
            return false;
        }
        
        unset($this->data[$resource->getName()][$id]);
        return true;
    }

    public function aggregate(Resource $resource, string $function, ?string $field = null, array $where = []): mixed
    {
        return 0;
    }

    public function resolveRelation(mixed $source, Resource $sourceResource, string $relationField, array $fields = []): mixed
    {
        return null;
    }

    public function beginTransaction(): void
    {
        $this->transaction = true;
    }

    public function commit(): void
    {
        $this->transaction = false;
    }

    public function rollback(): void
    {
        $this->transaction = false;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }
}
