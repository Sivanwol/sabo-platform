<?php

namespace Database\Factories;

use App\Models\VehicleAddon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleAddon>
 */
class VehicleAddonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 99),
        ];
    }
}
