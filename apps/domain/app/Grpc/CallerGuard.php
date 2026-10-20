<?php

namespace App\Grpc;

use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Generated\RpcCatalog;
use Sabo\Contracts\ProcessLog;

/**
 * Rejects a gRPC caller that the proto access list does not name.
 */
final class CallerGuard
{
    public function __construct(private readonly ProcessLog $log = new ProcessLog) {}

    /**
     * Allow the call or throw PermissionDenied and log a caller mismatch.
     */
    public function allow(string $service, string $rpc, string $caller): void
    {
        foreach (RpcCatalog::all() as $row) {
            if ($row['service'] === $service && $row['rpc'] === $rpc && in_array($caller, $row['callers'], true)) {
                return;
            }
        }

        $this->log->mismatch($service.'.'.$rpc, 'caller', ['caller' => $caller]);

        throw new PermissionDenied;
    }
}
