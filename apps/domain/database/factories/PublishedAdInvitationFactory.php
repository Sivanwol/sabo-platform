<?php

namespace Database\Factories;

use App\Models\AdvertiserProfile;
use App\Models\PublishedAd;
use App\Models\PublishedAdInvitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublishedAdInvitation>
 */
class PublishedAdInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $ad = PublishedAd::factory()->create();

        return [
            'published_ad_id' => $ad->id,
            'advertiser_profile_id' => $ad->advertiser_profile_id,
            'courier_user_id' => User::factory()->withCourierProfile(),
            'invited_by_user_id' => AdvertiserProfile::query()->find($ad->advertiser_profile_id)?->user_id ?? User::factory()->advertiserUser(),
            'message' => 'נשמח שתבדוק את המשלוח הזה',
            'status' => 'pending',
            'applied_applicant_lead_id' => null,
            'applied_at' => null,
        ];
    }
}
