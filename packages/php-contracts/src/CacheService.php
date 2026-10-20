<?php

namespace Sabo\Contracts;

/**
 * The only cache. NONE is never stored. A dead store is BYPASS, not a failure.
 */
final class CacheService
{
    /** @param  array<string, array{value: mixed, expires: int}>  $store */
    public function __construct(private array $store = [], private readonly bool $down = false) {}

    /**
     * @param  callable(): mixed  $source
     * @return array{value: mixed, header: string}
     */
    public function remember(string $scope, string $key, int $ttl, callable $source): array
    {
        if ($scope === 'NONE' || $ttl <= 0 || $this->down) {
            return ['value' => $source(), 'header' => 'BYPASS'];
        }
        $hit = $this->store[$key] ?? null;
        if (is_array($hit) && $hit['expires'] >= time()) {
            return ['value' => $hit['value'], 'header' => 'HIT'];
        }
        $value = $source();
        $this->store[$key] = ['value' => $value, 'expires' => time() + $ttl];

        return ['value' => $value, 'header' => 'MISS'];
    }

    /**
     * Drop entries whose key contains one of the tags.
     */
    public function invalidate(array $tags): int
    {
        $removed = 0;
        foreach (array_keys($this->store) as $key) {
            foreach ($tags as $tag) {
                if (str_contains((string) $key, $tag)) {
                    unset($this->store[$key]);
                    $removed++;
                    break;
                }
            }
        }

        return $removed;
    }
}
