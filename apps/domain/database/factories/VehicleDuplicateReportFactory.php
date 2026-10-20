<?php

namespace Database\Factories;

use App\Models\CourierVehicle;
use App\Models\User;
use App\Models\VehicleDuplicateReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleDuplicateReport>
 */
class VehicleDuplicateReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_identifier' => '1234567',
            'normalized_vehicle_identifier' => '1234567',
            'attempting_user_id' => User::factory(),
            'existing_user_id' => User::factory(),
            'existing_courier_vehicle_id' => CourierVehicle::factory(),
            'context' => 'dashboard_profile',
            'attempting_phone' => '0500000000',
            'existing_phone' => '0510000000',
            'status' => 'open',
            'metadata' => [],
        ];
    }
}
