<?php

namespace Database\Factories;

use App\Models\AdvertiserProfile;
use App\Models\MarketingRecommendation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketingRecommendation>
 */
class MarketingRecommendationFactory extends Factory
{
    protected $model = MarketingRecommendation::class;

    public function definition(): array
    {
        return [
            'advertiser_profile_id' => AdvertiserProfile::factory(),
            'body' => fake()->sentence(12),
            'is_published' => true,
        ];
    }
}
