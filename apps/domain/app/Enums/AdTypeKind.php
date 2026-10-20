<?php

namespace App\Enums;

enum AdTypeKind: string
{
    case SingleDelivery = 'single_delivery';
    case DeliveryList = 'delivery_list';
    case PickupList = 'pickup_list';
    case CourierHourly = 'courier_hourly';
    case CourierPerDelivery = 'courier_per_delivery';

    public function label(): string
    {
        return __('platform.ad_kinds.'.$this->value);
    }

    /**
     * Single-delivery ads carry packaged cargo items.
     */
    public function requiresCargo(): bool
    {
        return $this === self::SingleDelivery;
    }

    /**
     * Kinds that distribute work across per-city allocation rows (qty + price).
     */
    public function usesCityAllocations(): bool
    {
        return match ($this) {
            self::DeliveryList, self::PickupList, self::CourierPerDelivery => true,
            default => false,
        };
    }

    /**
     * Courier-hire kinds describe an employment engagement rather than a single parcel.
     */
    public function isCourierHire(): bool
    {
        return match ($this) {
            self::CourierHourly, self::CourierPerDelivery => true,
            default => false,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $kind): string => $kind->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $kind): array => [$kind->value => $kind->label()])
            ->all();
    }
}
