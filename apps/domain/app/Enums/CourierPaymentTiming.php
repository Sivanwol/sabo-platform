<?php

namespace App\Enums;

enum CourierPaymentTiming: string
{
    case AtCompletion = 'at_completion';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function label(): string
    {
        return __('admin.states.courier_payment_timings.'.$this->value);
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $timing): string => $timing->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $timing): array => [$timing->value => $timing->label()])
            ->all();
    }
}
