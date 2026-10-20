<?php

namespace Database\Factories;

use App\Models\CreditCoupon;
use App\Models\CreditCouponRecipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditCouponRecipient>
 */
class CreditCouponRecipientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $email = $this->faker->unique()->safeEmail();
        $phone = '05'.$this->faker->numerify('########');

        return [
            'credit_coupon_id' => CreditCoupon::factory(),
            'email' => $email,
            'normalized_email' => CreditCouponRecipient::normalizeEmail($email),
            'phone' => $phone,
            'normalized_phone' => CreditCouponRecipient::normalizePhone($phone),
            'credits' => $this->faker->optional()->numberBetween(20, 300),
            'redeemed_at' => null,
            'metadata' => [],
        ];
    }
}
