<?php

namespace Database\Factories;

use App\Models\DynamicForm;
use App\Models\DynamicFormSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DynamicFormSubmission>
 */
class DynamicFormSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dynamic_form_id' => DynamicForm::factory(),
            'answers' => ['experience' => 'שנה'],
            'meta' => ['source' => 'factory'],
            'status' => 'submitted',
        ];
    }
}
