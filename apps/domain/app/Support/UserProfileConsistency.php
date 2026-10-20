<?php

namespace App\Support;

use App\Models\AdvertiserProfile;
use App\Models\CourierProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UserProfileConsistency
{
    public function syncAdvertiserProfile(AdvertiserProfile $advertiserProfile): void
    {
        $user = $advertiserProfile->user;

        if (! $user instanceof User) {
            return;
        }

        DB::transaction(function () use ($user): void {
            Role::findOrCreate('advertiser_user', 'web');

            $user->forceFill(['account_type' => 'advertiser'])->save();
            $user->assignRole('advertiser_user');
        });
    }

    public function syncCourierProfile(CourierProfile $courierProfile): void
    {
        $user = $courierProfile->user;

        if (! $user instanceof User) {
            return;
        }

        DB::transaction(function () use ($user): void {
            Role::findOrCreate('delivery_user', 'web');

            $user->forceFill(['account_type' => 'delivery'])->save();
            $user->assignRole('delivery_user');
        });
    }
}
