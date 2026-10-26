<?php

namespace App\Support;

use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Staff\StaffActor;

/**
 * Request-scoped staff actor for the current domain RPC.
 */
final class CurrentStaffActor
{
    private static ?StaffActor $actor = null;

    public static function set(?StaffActor $actor): void
    {
        self::$actor = $actor;
    }

    public static function get(): ?StaffActor
    {
        return self::$actor;
    }

    public static function require(): StaffActor
    {
        if (self::$actor === null) {
            throw new PermissionDenied;
        }

        return self::$actor;
    }

    public static function clear(): void
    {
        self::$actor = null;
    }
}
