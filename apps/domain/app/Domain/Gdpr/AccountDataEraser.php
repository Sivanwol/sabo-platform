<?php

namespace App\Domain\Gdpr;

use App\Models\User;

interface AccountDataEraser
{
    public function erase(User $user): void;
}
