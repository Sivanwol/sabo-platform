<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\ApplicantLead;
use App\Models\PublishedAd;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicantLead>
 */
class ApplicantLeadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'published_ad_id' => PublishedAd::factory(),
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'phone' => '05'.$this->faker->numerify('########'),
            'vehicle_type' => VehicleType::Motorcycle->value,
            'phone_verified' => true,
            'custom_answers' => ['experience' => 'שנה'],
            'match_status' => 'matched',
            'payment_match_status' => 'matched',
            'status' => 'accepted',
        ];
    }
}
