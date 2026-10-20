<?php

namespace Database\Factories;

use App\Models\AdvertiserProfile;
use App\Models\PaymentIntent;
use App\Models\PublishedAd;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentIntent>
 */
class PaymentIntentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'advertiser_profile_id' => AdvertiserProfile::factory(),
            'published_ad_id' => PublishedAd::factory(),
            'provider' => 'cardcom',
            'local_reference' => 'ad-'.$this->faker->unique()->numerify('#######'),
            'amount_minor' => 10000,
            'currency' => 'ILS',
            'vat_rate' => 18,
            'status' => 'pending',
            'request_payload' => [],
            'response_payload' => [],
        ];
    }
}
