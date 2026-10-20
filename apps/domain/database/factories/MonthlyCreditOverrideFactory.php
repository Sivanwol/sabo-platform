<?php

namespace Database\Factories;

use App\Models\MonthlyCreditOverride;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonthlyCreditOverride>
 */
class MonthlyCreditOverrideFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'is_excluded' => false,
            'credits' => $this->faker->numberBetween(20, 300),
            'reason' => $this->faker->sentence(),
            'starts_at' => null,
            'ends_at' => null,
        ];
    }
}
