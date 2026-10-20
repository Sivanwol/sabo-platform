<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class BirthDate
{
    /**
     * Minimum age (in years) required to open an account.
     */
    public const MINIMUM_AGE = 18;

    /**
     * The most recent birth date that still satisfies the minimum age.
     *
     * Anyone born after this date is younger than the minimum age and must
     * not be able to register.
     */
    public static function maximumDate(): Carbon
    {
        return Carbon::today()->subYears(self::MINIMUM_AGE);
    }

    /**
     * Validation rules enforcing an optional, real, past date for someone who
     * is at least the minimum age.
     *
     * @return array<int, string>
     */
    public static function rules(): array
    {
        return ['nullable', 'date', 'before_or_equal:'.self::maximumDate()->format('Y-m-d')];
    }
}
