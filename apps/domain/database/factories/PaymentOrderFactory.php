<?php

namespace Database\Factories;

use App\Models\PaymentIntent;
use App\Models\PaymentOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentOrder>
 */
class PaymentOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_intent_id' => PaymentIntent::factory(),
            'provider' => 'cardcom',
            'transaction_id' => (string) $this->faker->unique()->numberBetween(100000, 999999999),
            'document_number' => (string) $this->faker->unique()->numberBetween(1000, 999999),
            'amount_minor' => 10000,
            'currency' => 'ILS',
            'status' => 'paid',
            'raw_payload' => [],
            'ordered_at' => now(),
        ];
    }
}
