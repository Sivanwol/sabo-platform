<?php

namespace App\Enums;

enum AdvertiserType: string
{
    case PrivatePerson = 'private_person';
    case Business = 'business';

    public function label(): string
    {
        return __('admin.states.advertiser_types.'.$this->value);
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }
}
