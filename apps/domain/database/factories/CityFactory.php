<?php

namespace Database\Factories;

use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->city().' '.$this->faker->unique()->numberBetween(1000, 9999);

        return [
            'name' => $name,
            'slug' => str($name)->slug()->append('-'.$this->faker->unique()->numberBetween(1000, 9999))->toString(),
            'status' => 'active',
        ];
    }
}
