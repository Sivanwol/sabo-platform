<?php

namespace App\Grpc;

use Sabo\Contracts\Exceptions\ResourceBusy;
use Sabo\Contracts\Exceptions\TransactionFailed;
use Sabo\Contracts\PlatformException;
use Throwable;

/**
 * Runs a write up to three times, then returns the last lock or transaction error.
 */
final class LockedWrite
{
    /**
     * @template T
     *
     * @param  callable(int): T  $callback
     * @return T
     */
    public function run(callable $callback, int $attempts = 3): mixed
    {
        $last = null;
        for ($try = 1; $try <= $attempts; $try++) {
            try {
                return $callback($try);
            } catch (ResourceBusy|TransactionFailed $e) {
                $last = $e;
            }
        }

        if ($last instanceof PlatformException) {
            throw $last;
        }

        throw new TransactionFailed(attemptsMade: $attempts);
    }

    /**
     * Map an unexpected throwable to a transaction failure after the last try.
     */
    public function failed(Throwable $e, int $attempts): never
    {
        throw new TransactionFailed($e->getMessage(), $attempts);
    }
}
