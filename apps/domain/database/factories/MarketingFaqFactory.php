<?php

namespace Database\Factories;

use App\Enums\FaqPlacement;
use App\Models\MarketingFaq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketingFaq>
 */
class MarketingFaqFactory extends Factory
{
    protected $model = MarketingFaq::class;

    public function definition(): array
    {
        return [
            'placement' => FaqPlacement::Home->value,
            'question' => fake()->sentence(),
            'answer' => fake()->paragraph(),
            'is_published' => true,
            'sort_order' => 0,
            'image_file_id' => null,
        ];
    }

    public function placedAt(FaqPlacement $placement): static
    {
        return $this->state(fn (): array => ['placement' => $placement->value]);
    }
}
