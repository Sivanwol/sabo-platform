<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\CourierProfile;
use App\Models\CourierVehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourierVehicle>
 */
class CourierVehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'courier_profile_id' => CourierProfile::factory(),
            'vehicle_type' => VehicleType::BicycleScooter->value,
            'vehicle_identifier' => null,
            'normalized_vehicle_identifier' => null,
            'vehicle_accessories' => [],
            'vehicle_addons' => [],
            'vehicle_test_valid' => null,
            'insurance_valid' => null,
        ];
    }
}
