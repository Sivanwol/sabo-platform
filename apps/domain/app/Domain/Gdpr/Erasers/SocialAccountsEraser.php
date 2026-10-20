<?php

namespace App\Domain\Gdpr\Erasers;

use App\Domain\Gdpr\AccountDataEraser;
use App\Models\SocialAccountLinkToken;
use App\Models\User;

class SocialAccountsEraser implements AccountDataEraser
{
    public function erase(User $user): void
    {
        $user->socialAccounts()->delete();

        SocialAccountLinkToken::query()
            ->where('user_id', $user->getKey())
            ->delete();
    }
}
