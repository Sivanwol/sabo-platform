<?php

namespace Database\Factories;

use App\Models\DynamicForm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DynamicForm>
 */
class DynamicFormFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'טופס מועמד',
            'slug' => $this->faker->unique()->slug(),
            'context' => 'applicant',
            'schema' => [
                ['key' => 'experience', 'type' => 'text', 'label' => 'ניסיון', 'required' => true],
            ],
            'status' => 'active',
        ];
    }
}
