<?php

namespace App\Grpc;

use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Generated\RpcCatalog;
use Sabo\Contracts\ProcessLog;
use Sabo\Contracts\Staff\StaffActor;

/**
 * Rejects a gRPC caller that the proto access list does not name.
 * BACKOFFICE calls (except staff login) must carry an actor.
 */
final class CallerGuard
{
    /**
     * RPCs that authenticate the staff session — no actor yet.
     *
     * @var list<string>
     */
    private const ACTOR_OPTIONAL = [
        'IdentityService.AuthenticateStaff',
        'IdentityService.SendStaffLoginCode',
        'IdentityService.VerifyStaffLoginCode',
        'IdentityService.RequestPasswordReset',
        'IdentityService.ConfirmPasswordReset',
    ];

    public function __construct(private readonly ProcessLog $log = new ProcessLog) {}

    /**
     * Allow the call or throw PermissionDenied and log a caller mismatch.
     */
    public function allow(string $service, string $rpc, string $caller, ?StaffActor $actor = null): void
    {
        foreach (RpcCatalog::all() as $row) {
            if ($row['service'] === $service && $row['rpc'] === $rpc && in_array($caller, $row['callers'], true)) {
                if ($caller === 'BACKOFFICE' && ! in_array("{$service}.{$rpc}", self::ACTOR_OPTIONAL, true) && $actor === null) {
                    $this->log->mismatch($service.'.'.$rpc, 'actor', ['caller' => $caller]);

                    throw new PermissionDenied;
                }

                return;
            }
        }

        $this->log->mismatch($service.'.'.$rpc, 'caller', ['caller' => $caller]);

        throw new PermissionDenied;
    }
}
