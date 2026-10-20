<?php

namespace Database\Factories;

use App\Models\AdTemplate;
use App\Models\AdvertiserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdTemplate>
 */
class AdTemplateFactory extends Factory
{
    protected $model = AdTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'advertiser_profile_id' => AdvertiserProfile::factory(),
            'name' => 'תבנית '.$this->faker->words(2, true),
            'payload' => [
                'title' => 'משלוח מתבנית',
                'body' => 'תיאור מתבנית',
            ],
        ];
    }
}
