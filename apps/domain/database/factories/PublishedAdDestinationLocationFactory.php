<?php

namespace Database\Factories;

use App\Models\PublishedAd;
use App\Models\PublishedAdDestinationLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublishedAdDestinationLocation>
 */
class PublishedAdDestinationLocationFactory extends Factory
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
            'recipient_name' => $this->faker->name(),
            'city' => 'רמת גן',
            'street' => 'רחוב זבוטינסקי',
            'address_line' => 'רחוב זבוטינסקי 20, רמת גן',
            'window_start_time' => '11:00',
            'window_end_time' => '12:00',
            'notes' => null,
        ];
    }
}
