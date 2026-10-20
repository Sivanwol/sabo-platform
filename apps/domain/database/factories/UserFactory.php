<?php

namespace Database\Factories;

use App\Models\AdvertiserProfile;
use App\Models\City;
use App\Models\CourierProfile;
use App\Models\CourierVehicle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '05'.fake()->unique()->numerify('########'),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => 'active',
            'onboarding_completed_at' => now(),
            'onboarding_expires_at' => null,
            'onboarding_password_confirmed_at' => now(),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function advertiserUser(): static
    {
        return $this->state(fn (array $attributes): array => [
            'account_type' => 'advertiser',
        ])->afterCreating(function (User $user): void {
            Role::findOrCreate('advertiser_user', 'web');
            $user->assignRole('advertiser_user');
        });
    }

    public function deliveryUser(): static
    {
        return $this->state(fn (array $attributes): array => [
            'account_type' => 'delivery',
        ])->afterCreating(function (User $user): void {
            Role::findOrCreate('delivery_user', 'web');
            $user->assignRole('delivery_user');
        });
    }

    public function courier(): static
    {
        return $this->deliveryUser();
    }

    public function pendingOnboarding(string $accountType = 'delivery'): static
    {
        return $this->state(fn (array $attributes): array => [
            'account_type' => $accountType,
            'status' => 'pending',
            'email_verified_at' => now(),
            'phone_verified_at' => null,
            'onboarding_completed_at' => null,
            'onboarding_expires_at' => now()->addWeek(),
            'onboarding_password_confirmed_at' => null,
        ]);
    }

    public function withAdvertiserProfile(): static
    {
        return $this->advertiserUser()->afterCreating(function (User $user): void {
            AdvertiserProfile::factory()->create(['user_id' => $user->id]);
        });
    }

    public function withCourierProfile(): static
    {
        return $this->courier()->afterCreating(function (User $user): void {
            $profile = CourierProfile::factory()->create(['user_id' => $user->id]);
            $profile->cities()->attach(City::factory()->create());
            CourierVehicle::factory()->create([
                'courier_profile_id' => $profile->id,
                'vehicle_type' => $profile->vehicle_type,
                'vehicle_accessories' => $profile->vehicle_accessories,
                'vehicle_test_valid' => $profile->vehicle_test_valid,
                'insurance_valid' => $profile->insurance_valid,
            ]);
        });
    }
}
