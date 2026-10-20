<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** ponytail: mirrors resources/js/lib/schedule-slots.ts; upgrade if advertisers cross timezones. */
class SchedulePublishSlots
{
    private const LEAD_MINUTES = 40;

    /** @var array<int, int> */
    private const SLOT_MINUTES = [0, 30];

    public static function isValid(CarbonInterface|string $scheduledAt, ?CarbonInterface $now = null): bool
    {
        $slot = $scheduledAt instanceof CarbonInterface
            ? $scheduledAt->copy()
            : now()->parse($scheduledAt);
        $now ??= now();

        if ((int) $slot->second !== 0 || ! in_array((int) $slot->minute, self::SLOT_MINUTES, true)) {
            return false;
        }

        return $slot->greaterThanOrEqualTo($now->copy()->addMinutes(self::LEAD_MINUTES));
    }
}
