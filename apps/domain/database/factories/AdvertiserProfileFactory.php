<?php

namespace Database\Factories;

use App\Models\AdvertiserProfile;
use App\Models\Category;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdvertiserProfile>
 */
class AdvertiserProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->advertiserUser(),
            'city_id' => City::factory(),
            'category_id' => Category::query()->inRandomOrder()->value('id') ?? Category::factory()->create()->id,
            'custom_category' => null,
            'advertiser_type' => 'business',
            'display_name' => $this->faker->company(),
            'street' => $this->faker->streetName(),
            'building_number' => (string) $this->faker->buildingNumber(),
        ];
    }

    public function incomplete(): static
    {
        return $this;
    }

    public function customCategory(?string $value = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'category_id' => null,
            'custom_category' => $value ?? $this->faker->words(2, true),
        ]);
    }
}
