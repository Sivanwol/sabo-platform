<?php

namespace Database\Factories;

use App\Models\PaymentOrder;
use App\Models\RefundRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RefundRequest>
 */
class RefundRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_order_id' => PaymentOrder::factory(),
            'type' => 'refund',
            'amount_minor' => 10000,
            'currency' => 'ILS',
            'reason' => 'בקשת החזר',
            'status' => 'pending',
            'request_payload' => [],
            'response_payload' => [],
        ];
    }
}
