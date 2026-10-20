<?php

namespace Database\Factories;

use App\Models\CreditPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditPackage>
 */
class CreditPackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->numberBetween(20, 500).' קרדיטים',
            'credits' => $this->faker->randomElement([20, 50, 100, 200, 500]),
            'amount_minor' => $this->faker->numberBetween(2000, 50000),
            'currency' => 'ILS',
            'is_active' => true,
            'sort_order' => $this->faker->numberBetween(1, 50),
        ];
    }
}
