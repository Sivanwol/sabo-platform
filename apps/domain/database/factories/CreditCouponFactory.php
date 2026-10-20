<?php

namespace Database\Factories;

use App\Models\CreditCoupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditCoupon>
 */
class CreditCouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => CreditCoupon::normalizeCode($this->faker->unique()->bothify('SABO-####')),
            'name' => $this->faker->words(2, true),
            'credits' => $this->faker->randomElement([25, 50, 100]),
            'is_active' => true,
            'max_redemptions' => null,
            'max_redemptions_per_advertiser' => 1,
            'starts_at' => null,
            'expires_at' => now()->addMonth(),
            'metadata' => [],
        ];
    }
}
