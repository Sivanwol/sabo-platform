<?php

namespace Database\Factories;

use App\Models\MarketplaceVehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketplaceVehicleType>
 */
class MarketplaceVehicleTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => $this->faker->unique()->slug(2),
            'name' => $this->faker->words(2, true),
            'max_weight_kg' => $this->faker->numberBetween(15, 1000),
            'requires_license' => true,
            'requires_motorized_confirmations' => true,
            'accepted_license_types' => [],
            'is_active' => true,
            'is_advertiser_visible' => true,
            'sort_order' => $this->faker->numberBetween(1, 100),
        ];
    }
}
