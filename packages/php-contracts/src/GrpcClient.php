<?php

namespace Sabo\Contracts;

use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Generated\RpcCatalog;

/**
 * Shared caller. Validates access, retries retryable codes at most twice, then throws.
 */
final class GrpcClient
{
    public function __construct(private readonly ProcessLog $log = new ProcessLog) {}

    /**
     * Call one RPC. $attempt receives the try number starting at 1.
     *
     * @template T
     * @param  callable(int): T  $attempt
     * @return T
     */
    public function call(string $service, string $rpc, string $caller, callable $attempt): mixed
    {
        $this->assertCaller($service, $rpc, $caller);
        $tries = 0;
        beginning:
        $tries++;
        try {
            return $attempt($tries);
        } catch (PlatformException $e) {
            if ($e->errorCode->retryable() && $tries <= 2) {
                goto beginning;
            }
            throw $e;
        }
    }

    /**
     * Reject a caller that the proto does not list.
     */
    public function assertCaller(string $service, string $rpc, string $caller): void
    {
        foreach (RpcCatalog::all() as $row) {
            if ($row['service'] === $service && $row['rpc'] === $rpc) {
                if (! in_array($caller, $row['callers'], true)) {
                    $this->log->mismatch($service.'.'.$rpc, 'caller', ['caller' => $caller]);
                    throw new PermissionDenied();
                }

                return;
            }
        }
    }
}
