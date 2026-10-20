<?php

namespace App\Support;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Support\Carbon;

class ScheduleFrequency
{
    public const Monthly = 'monthly';

    public const Weekly = 'weekly';

    public const Daily = 'daily';

    public const EveryTenMinutes = 'every_ten_minutes';

    public const EveryMinute = 'every_minute';

    public static function apply(Event $event, string $frequency): Event
    {
        return match ($frequency) {
            self::EveryMinute => $event->everyMinute(),
            self::EveryTenMinutes => $event->everyTenMinutes(),
            self::Daily => $event->daily(),
            self::Weekly => $event->weekly(),
            default => $event->monthly(),
        };
    }

    public static function periodKey(string $frequency, ?Carbon $now = null): string
    {
        $now ??= now();

        return match ($frequency) {
            self::EveryMinute => $now->format('Y-m-d-H-i'),
            self::EveryTenMinutes => $now->format('Y-m-d-H').'-'.floor((int) $now->format('i') / 10),
            self::Daily => $now->toDateString(),
            self::Weekly => $now->copy()->startOfWeek()->format('o-W'),
            default => $now->format('Y-m'),
        };
    }

    /**
     * @return array<int, string>
     */
    public static function grantFrequencies(): array
    {
        return [
            self::Monthly,
            self::Daily,
            self::EveryTenMinutes,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function cleanupFrequencies(): array
    {
        return [
            self::Weekly,
            self::Daily,
            self::EveryTenMinutes,
        ];
    }
}
