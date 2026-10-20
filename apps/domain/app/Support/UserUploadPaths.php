<?php

namespace App\Support;

use App\Models\User;

class UserUploadPaths
{
    public static function profile(User|int|string $user): string
    {
        $id = $user instanceof User ? $user->id : $user;

        return "{$id}/profile";
    }

    public static function ads(User|int|string $user): string
    {
        $id = $user instanceof User ? $user->id : $user;

        return "{$id}/ads";
    }
}
