<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\City;
use App\Models\CourierProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourierProfile>
 */
class CourierProfileFactory extends Factory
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
            'city_id' => City::factory(),
            'vehicle_type' => VehicleType::BicycleScooter->value,
            'vehicle_accessories' => [],
            'equipment' => [],
            'license_types' => ['none'],
            'payment_methods' => [],
            'board_preferences' => ['sort' => 'newest', 'promoted_first' => true],
            'bio' => $this->faker->sentence(),
        ];
    }

    public function incomplete(): static
    {
        return $this;
    }
}
