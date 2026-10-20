<?php

namespace App\Enums;

enum AccountType: string
{
    case Advertiser = 'advertiser';
    case Delivery = 'delivery';

    public function roleName(): string
    {
        return match ($this) {
            self::Advertiser => 'advertiser_user',
            self::Delivery => 'delivery_user',
        };
    }

    public function profileRelation(): string
    {
        return match ($this) {
            self::Advertiser => 'advertiserProfile',
            self::Delivery => 'courierProfile',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }
}
