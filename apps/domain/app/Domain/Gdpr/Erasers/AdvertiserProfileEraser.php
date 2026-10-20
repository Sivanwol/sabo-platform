<?php

namespace App\Domain\Gdpr\Erasers;

use App\Domain\Gdpr\AccountDataEraser;
use App\Models\AdvertiserProfile;
use App\Models\User;

class AdvertiserProfileEraser implements AccountDataEraser
{
    public function erase(User $user): void
    {
        $profile = $user->advertiserProfile;

        if (! $profile instanceof AdvertiserProfile) {
            return;
        }

        $profile->forceFill([
            'display_name' => null,
            'custom_category' => null,
            // street/building_number are NOT NULL columns; blank them instead of nulling.
            'street' => '',
            'building_number' => '',
            'unit_type' => null,
            'unit_number' => null,
            'floor' => null,
            'entrance' => null,
            'arrival_notes' => null,
            'description' => null,
            'logo_path' => null,
            'website_url' => null,
            'facebook_url' => null,
            'tiktok_url' => null,
        ])->save();

        // ponytail: 'removed' is the terminal state staff/advertiser flows use to take an ad
        // off the board (matches PublishedAdModerationController::remove). Bulk update keeps
        // the rows for accounting; ends_at now() ensures they fall out of active listings.
        $profile->publishedAds()->update([
            'status' => 'removed',
            'ends_at' => now(),
        ]);
    }
}
