<?php

namespace Database\Factories;

use App\Models\AdAssignment;
use App\Models\CourierReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourierReview>
 */
class CourierReviewFactory extends Factory
{
    protected $model = CourierReview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ad_assignment_id' => AdAssignment::factory(),
            'courier_user_id' => User::factory()->withCourierProfile(),
            'author_user_id' => User::factory()->withAdvertiserProfile(),
            'rating' => fake()->numberBetween(1, 5),
            'body' => fake()->optional()->sentence(),
        ];
    }

    public function forAssignment(AdAssignment $assignment): static
    {
        return $this->state(fn (): array => [
            'ad_assignment_id' => $assignment->id,
            'courier_user_id' => $assignment->courier_user_id,
        ]);
    }
}
