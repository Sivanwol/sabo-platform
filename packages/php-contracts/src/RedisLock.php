<?php

namespace Sabo\Contracts;

use Sabo\Contracts\Exceptions\ResourceBusy;

/**
 * Runs a critical section only when the lock is acquired.
 */
final class RedisLock
{
    /**
     * @template T
     * @param  callable(): bool  $acquire
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(callable $acquire, callable $callback): mixed
    {
        if (! $acquire()) {
            throw new ResourceBusy();
        }

        return $callback();
    }
}
