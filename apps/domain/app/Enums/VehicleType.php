<?php

namespace App\Enums;

enum VehicleType: string
{
    case BicycleScooter = 'bicycle_scooter';
    case Motorcycle = 'motorcycle';
    case PrivateCar = 'private_car';
    case SmallCommercial = 'small_commercial';
    case LargeCommercial = 'large_commercial';

    public function label(): string
    {
        return __('vehicles.types.'.$this->value);
    }

    public function maxWeightKg(): int
    {
        return match ($this) {
            self::BicycleScooter, self::Motorcycle => 15,
            self::PrivateCar => 50,
            self::SmallCommercial => 300,
            self::LargeCommercial => 1000,
        };
    }

    public function requiresLicense(): bool
    {
        return $this !== self::BicycleScooter;
    }

    /**
     * Maximum number of delivery cities a courier with this vehicle may select.
     */
    public function maxDeliveryCities(): int
    {
        return match ($this) {
            self::BicycleScooter, self::Motorcycle => 2,
            self::PrivateCar, self::SmallCommercial => 6,
            self::LargeCommercial => 8,
        };
    }

    public function requiresMotorizedConfirmations(): bool
    {
        return $this !== self::BicycleScooter;
    }

    public function isCurrentIntegrationVisible(): bool
    {
        return $this !== self::LargeCommercial;
    }

    /**
     * @return array<int, string>
     */
    public function acceptedLicenseTypes(): array
    {
        return match ($this) {
            self::BicycleScooter => DriverLicenseType::values(),
            self::Motorcycle => [
                DriverLicenseType::A2->value,
                DriverLicenseType::A1->value,
                DriverLicenseType::A->value,
            ],
            self::PrivateCar => [
                DriverLicenseType::B->value,
            ],
            self::SmallCommercial => [
                DriverLicenseType::B->value,
                DriverLicenseType::C1->value,
            ],
            self::LargeCommercial => [
                DriverLicenseType::C1->value,
                DriverLicenseType::C->value,
                DriverLicenseType::CPlusE->value,
            ],
        };
    }

    /**
     * @return array<string, array{label: string, max_weight_kg: int, requires_license: bool, requires_motorized_confirmations: bool, accepted_license_types: array<int, string>}>
     */
    public static function configuration(): array
    {
        return collect(self::cases())
            ->filter(fn (self $type): bool => $type->isCurrentIntegrationVisible())
            ->mapWithKeys(fn (self $type): array => [
                $type->value => [
                    'label' => $type->label(),
                    'max_weight_kg' => $type->maxWeightKg(),
                    'max_delivery_cities' => $type->maxDeliveryCities(),
                    'requires_license' => $type->requiresLicense(),
                    'requires_motorized_confirmations' => $type->requiresMotorizedConfirmations(),
                    'accepted_license_types' => $type->acceptedLicenseTypes(),
                ],
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->filter(fn (self $type): bool => $type->isCurrentIntegrationVisible())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function advertiserVisibleValues(): array
    {
        return collect(self::cases())
            ->filter(fn (self $type): bool => $type->isCurrentIntegrationVisible())
            ->map(fn (self $type): string => $type->value)
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function currentIntegrationValues(): array
    {
        return collect(self::cases())
            ->filter(fn (self $type): bool => $type->isCurrentIntegrationVisible())
            ->map(fn (self $type): string => $type->value)
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }
}
