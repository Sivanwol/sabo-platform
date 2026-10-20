<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserSecurityEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserSecurityEvent>
 */
class UserSecurityEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'event_type' => $this->faker->randomElement(['login', 'logout']),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
            'device_summary' => 'Browser session',
            'metadata' => [],
            'occurred_at' => now(),
        ];
    }
}
