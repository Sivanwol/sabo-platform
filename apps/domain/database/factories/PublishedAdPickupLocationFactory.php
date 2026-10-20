<?php

namespace Database\Factories;

use App\Models\PublishedAd;
use App\Models\PublishedAdPickupLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublishedAdPickupLocation>
 */
class PublishedAdPickupLocationFactory extends Factory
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
            'sort_order' => 1,
            'contact_name' => $this->faker->name(),
            'city' => 'תל אביב',
            'street' => 'רחוב הרצל',
            'address_line' => 'רחוב הרצל 10, תל אביב',
            'window_start_time' => '09:00',
            'window_end_time' => '10:00',
            'notes' => null,
        ];
    }
}
