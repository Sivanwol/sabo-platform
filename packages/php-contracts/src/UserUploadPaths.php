<?php

namespace Sabo\Contracts;

/**
 * Bucket folder layout for user uploads. Shared by domain and platform-api.
 */
final class UserUploadPaths
{
    public static function profile(int|string $userId): string
    {
        return "{$userId}/profile";
    }

    public static function ads(int|string $userId): string
    {
        return "{$userId}/ads";
    }
}
