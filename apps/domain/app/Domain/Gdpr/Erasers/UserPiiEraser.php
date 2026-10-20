<?php

namespace App\Domain\Gdpr\Erasers;

use App\Domain\Gdpr\AccountDataEraser;
use App\Models\User;

class UserPiiEraser implements AccountDataEraser
{
    public function erase(User $user): void
    {
        $user->forceFill([
            'first_name' => 'מחוק',
            'last_name' => 'מחוק',
            'name' => 'משתמש מחוק',
            'email' => "deleted+{$user->getKey()}@deleted.invalid",
            'phone' => null,
            'birth_date' => null,
            'residential_city_id' => null,
            'residential_street' => null,
            'residential_building_number' => null,
            'password' => null,
            'remember_token' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->saveQuietly();
    }
}
