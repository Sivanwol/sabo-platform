<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\PublishedAd;
use App\Models\PublishedAdCityAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublishedAdCityAllocation>
 */
class PublishedAdCityAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'published_ad_id' => PublishedAd::factory(),
            'city_id' => City::factory(),
            'kind' => 'deliver',
            'quantity' => $this->faker->numberBetween(1, 10),
            'price_minor' => $this->faker->numberBetween(2000, 8000),
            'sort_order' => 0,
        ];
    }

    public function pickup(): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => 'pickup']);
    }
}
