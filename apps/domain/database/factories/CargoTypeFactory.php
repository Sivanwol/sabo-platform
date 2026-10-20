<?php

namespace Database\Factories;

use App\Models\CargoType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CargoType>
 */
class CargoTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'slug' => $this->faker->unique()->slug(),
            'is_active' => true,
            'sort_order' => $this->faker->numberBetween(1, 50),
        ];
    }
}
