<?php

namespace App\Enums;

/**
 * Mirrors the domain's ad type kinds. The wire value is the string.
 */
enum AdTypeKind: string
{
    case SingleDelivery = 'single_delivery';
    case DeliveryList = 'delivery_list';
    case PickupList = 'pickup_list';
    case CourierHourly = 'courier_hourly';
    case CourierPerDelivery = 'courier_per_delivery';

    public function label(): string
    {
        return match ($this) {
            self::SingleDelivery => 'משלוח בודד',
            self::DeliveryList => 'רשימת משלוחים',
            self::PickupList => 'רשימת איסופים',
            self::CourierHourly => 'שליח לפי שעה',
            self::CourierPerDelivery => 'שליח לפי משלוח',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
