<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\AdType;
use App\Models\AdvertiserProfile;
use App\Models\Category;
use App\Models\City;
use App\Models\PublishedAd;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublishedAd>
 */
class PublishedAdFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_number' => $this->faker->unique()->numberBetween(1000000, 9999999),
            'advertiser_profile_id' => AdvertiserProfile::factory(),
            'ad_type_id' => AdType::factory(),
            'city_id' => City::factory(),
            'category_id' => Category::query()->inRandomOrder()->value('id') ?? Category::factory()->create()->id,
            'custom_category' => null,
            'title' => 'דרושים שליחים',
            'body' => 'דרושים שליחים להיום באזור המרכז.',
            'pickup_address' => 'רחוב הרצל 10, תל אביב',
            'destination_address' => 'רחוב זבוטינסקי 20, רמת גן',
            'pickup_items' => [
                ['name' => 'חבילות קטנות', 'quantity' => '2', 'weight_kg' => '4.5'],
            ],
            'destinations' => [
                ['recipient_name' => 'דלפק קבלה', 'address' => 'רחוב זבוטינסקי 20, רמת גן', 'notes' => 'מסירה ידנית'],
            ],
            'total_pickup_weight_kg' => 4.5,
            'is_fragile' => false,
            'delivery_count' => 2,
            'live_days' => 7,
            'compensation_mode' => 'fixed',
            'compensation_amount_minor' => 15000,
            'compensation_currency' => 'ILS',
            'estimated_hours' => null,
            'estimated_days' => null,
            'estimated_dropoffs' => 2,
            'allowed_vehicle_types' => [VehicleType::Motorcycle->value, VehicleType::BicycleScooter->value],
            'required_vehicle_addons' => [],
            'courier_payment_methods' => ['cash', 'bank_transfer'],
            'courier_payment_timing' => 'at_completion',
            'charged_credits' => 0,
            'pricing_snapshot' => [],
            'terms_accepted_at' => now(),
            'custom_applicant_questions' => [
                ['key' => 'experience', 'label' => 'כמה ניסיון יש לך?', 'required' => true],
            ],
            'payment_required' => true,
            'payment_status' => 'not_required',
            'is_internal' => false,
            'weight' => 1,
            'status' => 'active',
        ];
    }

    public function customCategory(?string $value = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'category_id' => null,
            'custom_category' => $value ?? $this->faker->words(2, true),
        ]);
    }
}
