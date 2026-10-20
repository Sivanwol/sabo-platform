<?php

namespace Database\Factories;

use App\Models\StoredFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StoredFile>
 */
class StoredFileFactory extends Factory
{
    protected $model = StoredFile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => (string) Str::ulid(),
            'path' => 'uploads/'.$this->faker->unique()->uuid().'.png',
            'original_name' => $this->faker->word().'.png',
            'mime' => 'image/png',
            'size' => $this->faker->numberBetween(100, 100000),
            'visibility' => 'public',
            'audiences' => null,
            'owner_id' => null,
            'public_url_expires_at' => now()->addMonth(),
        ];
    }

    public function private(): static
    {
        return $this->state(fn (): array => [
            'visibility' => 'private',
            'public_url_expires_at' => null,
        ]);
    }

    /**
     * @param  list<string>  $audiences
     */
    public function audience(array $audiences): static
    {
        return $this->state(fn (): array => [
            'visibility' => 'audience',
            'audiences' => $audiences,
            'public_url_expires_at' => null,
        ]);
    }
}
