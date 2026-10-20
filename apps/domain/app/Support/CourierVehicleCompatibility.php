<?php

namespace App\Support;

use App\Enums\DriverLicenseType;
use App\Enums\VehicleType;

class CourierVehicleCompatibility
{
    /**
     * Vehicle types eligible for add-ons that require a car-sized vehicle ("small car and up").
     *
     * @var array<int, string>
     */
    private const CAR_AND_UP_VEHICLES = [
        VehicleType::PrivateCar->value,
        VehicleType::SmallCommercial->value,
        VehicleType::LargeCommercial->value,
    ];

    /**
     * Per add-on eligible vehicle types. Unknown add-ons default to allow-all.
     *
     * @var array<string, array<int, string>>
     */
    private const ADDON_ELIGIBLE_VEHICLES = [
        'refrigeration' => self::CAR_AND_UP_VEHICLES,
        'freezing' => self::CAR_AND_UP_VEHICLES,
        'roof_rack' => self::CAR_AND_UP_VEHICLES,
        'trailer' => self::CAR_AND_UP_VEHICLES,
    ];

    /**
     * @param  array<int, mixed>|null  $licenses
     * @return array<int, string>
     */
    public function normalizeLicenses(?array $licenses): array
    {
        return DriverLicenseType::normalize($licenses);
    }

    /**
     * @param  array<int, mixed>|null  $licenses
     * @return array<int, string>
     */
    public function normalizedLicensesForVehicles(?array $licenses, array $vehicles): array
    {
        $normalized = $this->normalizeLicenses($licenses);

        if ($normalized !== []) {
            return $normalized;
        }

        $hasOnlyUnlicensedVehicles = collect($vehicles)
            ->every(function (array $vehicle): bool {
                $vehicleType = VehicleType::tryFrom((string) ($vehicle['vehicle_type'] ?? ''));

                return $vehicleType instanceof VehicleType && ! $vehicleType->requiresLicense();
            });

        return $hasOnlyUnlicensedVehicles ? [DriverLicenseType::None->value] : [];
    }

    /**
     * @param  array<int, string>  $licenses
     */
    public function vehicleIsCompatible(string $vehicleType, array $licenses): bool
    {
        $type = VehicleType::tryFrom($vehicleType);

        if (! $type instanceof VehicleType) {
            return false;
        }

        if (! $type->requiresLicense()) {
            return true;
        }

        return collect($licenses)
            ->intersect($type->acceptedLicenseTypes())
            ->isNotEmpty();
    }

    /**
     * @param  array<int, array<string, mixed>>  $vehicles
     * @param  array<int, string>  $licenses
     */
    public function firstIncompatibleVehicle(array $vehicles, array $licenses): ?int
    {
        foreach ($vehicles as $index => $vehicle) {
            if (! $this->vehicleIsCompatible((string) ($vehicle['vehicle_type'] ?? ''), $licenses)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $vehicle
     */
    public function vehicleRequiresMotorizedConfirmations(array $vehicle): bool
    {
        return VehicleType::tryFrom((string) ($vehicle['vehicle_type'] ?? ''))
            ?->requiresMotorizedConfirmations() ?? false;
    }

    public function vehicleSupportsAddon(string $vehicleType, string $addon): bool
    {
        $eligibleVehicles = self::ADDON_ELIGIBLE_VEHICLES[$addon] ?? null;

        if ($eligibleVehicles === null) {
            return true;
        }

        return in_array($vehicleType, $eligibleVehicles, true);
    }

    /**
     * Maximum delivery cities across all selected vehicles (highest allowance wins).
     *
     * @param  array<int, array<string, mixed>>  $vehicles
     */
    public function maxDeliveryCitiesForVehicles(array $vehicles): int
    {
        $max = collect($vehicles)
            ->map(fn (mixed $vehicle): int => VehicleType::tryFrom(
                (string) (is_array($vehicle) ? ($vehicle['vehicle_type'] ?? '') : '')
            )?->maxDeliveryCities() ?? 0)
            ->max();

        return $max !== null && $max > 0 ? (int) $max : 1;
    }

    /**
     * @param  array<string, mixed>  $vehicle
     */
    public function vehicleHasUnsupportedAddons(array $vehicle): bool
    {
        $vehicleType = (string) ($vehicle['vehicle_type'] ?? '');
        $addons = $vehicle['vehicle_addons'] ?? [];

        if (! is_array($addons)) {
            return false;
        }

        foreach ($addons as $addon) {
            if (! $this->vehicleSupportsAddon($vehicleType, (string) $addon)) {
                return true;
            }
        }

        return false;
    }
}
