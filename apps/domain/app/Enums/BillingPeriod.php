<?php

namespace App\Enums;

enum BillingPeriod: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function defaultPeriodLabel(): string
    {
        return match ($this) {
            self::Monthly => 'בחודש',
            self::Yearly => 'בשנה',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $period): string => $period->value, self::cases());
    }
}
