<?php

namespace Database\Factories;

use App\Models\AdvertiserProfile;
use App\Models\PublishedAd;
use App\Models\PublishedAdEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublishedAdEvent>
 */
class PublishedAdEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'published_ad_id' => PublishedAd::factory(),
            'advertiser_profile_id' => AdvertiserProfile::factory(),
            'user_id' => User::factory(),
            'event_type' => $this->faker->randomElement(['view', 'click', 'submission']),
            'session_key' => $this->faker->uuid(),
            'ip_hash' => sha1($this->faker->ipv4()),
            'metadata' => [],
            'occurred_at' => now(),
        ];
    }
}
