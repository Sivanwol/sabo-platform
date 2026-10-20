<?php

namespace App\Support;

use App\Models\CourierVehicle;
use App\Models\User;
use App\Models\VehicleDuplicateReport;
use Illuminate\Validation\Validator;

class VehiclePlateRegistry
{
    public static function normalize(?string $value): ?string
    {
        $normalized = preg_replace('/[^[:alnum:]]/u', '', mb_strtoupper(trim((string) $value)));

        return filled($normalized) ? $normalized : null;
    }

    /**
     * @param  array<int, mixed>  $vehicles
     */
    public function validate(User $user, array $vehicles, Validator $validator, string $context): void
    {
        $seen = [];

        foreach ($vehicles as $index => $vehicle) {
            if (! is_array($vehicle)) {
                continue;
            }

            $plate = is_string($vehicle['vehicle_identifier'] ?? null)
                ? $vehicle['vehicle_identifier']
                : null;
            $normalized = self::normalize($plate);

            if ($normalized === null) {
                continue;
            }

            if (array_key_exists($normalized, $seen)) {
                $validator->errors()->add("vehicles.{$index}.vehicle_identifier", __('validation.vehicle_plate_duplicate'));

                continue;
            }

            $seen[$normalized] = true;
            $existingVehicle = $this->existingVehicleForAnotherUser($user, $normalized);

            if (! $existingVehicle instanceof CourierVehicle) {
                continue;
            }

            $this->recordDuplicate($user, $existingVehicle, $plate, $normalized, $context);
            $validator->errors()->add("vehicles.{$index}.vehicle_identifier", __('validation.vehicle_plate_duplicate_reported'));
        }
    }

    private function existingVehicleForAnotherUser(User $user, string $normalized): ?CourierVehicle
    {
        return CourierVehicle::query()
            ->with('courierProfile.user')
            ->where('normalized_vehicle_identifier', $normalized)
            ->whereHas('courierProfile', fn ($query) => $query->where('user_id', '!=', $user->id))
            ->first();
    }

    private function recordDuplicate(
        User $attemptingUser,
        CourierVehicle $existingVehicle,
        string $plate,
        string $normalized,
        string $context,
    ): void {
        $existingUser = $existingVehicle->courierProfile?->user;

        if (! $existingUser instanceof User) {
            return;
        }

        VehicleDuplicateReport::query()->updateOrCreate(
            [
                'normalized_vehicle_identifier' => $normalized,
                'attempting_user_id' => $attemptingUser->id,
                'existing_user_id' => $existingUser->id,
                'status' => 'open',
            ],
            [
                'vehicle_identifier' => $plate,
                'existing_courier_vehicle_id' => $existingVehicle->id,
                'context' => $context,
                'attempting_phone' => $attemptingUser->phone,
                'existing_phone' => $existingUser->phone,
                'metadata' => [
                    'attempting_email' => $attemptingUser->email,
                    'existing_email' => $existingUser->email,
                ],
            ],
        );
    }
}
