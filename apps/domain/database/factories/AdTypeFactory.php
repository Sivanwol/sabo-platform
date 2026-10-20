<?php

namespace Database\Factories;

use App\Enums\AdTypeKind;
use App\Models\AdType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdType>
 */
class AdTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'slug' => $this->faker->unique()->slug(),
            'kind' => $this->faker->randomElement(AdTypeKind::values()),
            'is_active' => true,
            'is_public' => true,
            'sort_order' => $this->faker->numberBetween(1, 50),
        ];
    }

    public function kind(AdTypeKind $kind): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => $kind->value]);
    }
}
