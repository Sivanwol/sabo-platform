<?php

namespace App\Support;

class AdvertiserOperatingSchedule
{
    /**
     * @return array<string, string>
     */
    public static function dayLabels(): array
    {
        return [
            'sunday' => 'ראשון',
            'monday' => 'שני',
            'tuesday' => 'שלישי',
            'wednesday' => 'רביעי',
            'thursday' => 'חמישי',
            'friday' => 'שישי',
            'saturday' => 'שבת',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function days(): array
    {
        return array_keys(self::dayLabels());
    }

    /**
     * @return array<string, array{enabled: bool, all_day: bool, slots: array<int, array{from: string, to: string}>}>
     */
    public static function default(): array
    {
        return collect(self::days())
            ->mapWithKeys(fn (string $day): array => [
                $day => [
                    'enabled' => false,
                    'all_day' => false,
                    'slots' => [],
                ],
            ])
            ->all();
    }

    /**
     * @return array<string, array{enabled: bool, all_day: bool, slots: array<int, array{from: string, to: string}>}>
     */
    public static function normalize(mixed $schedule): array
    {
        $normalized = self::default();

        if (! is_array($schedule)) {
            return $normalized;
        }

        foreach (self::days() as $day) {
            $daySchedule = $schedule[$day] ?? [];

            if (! is_array($daySchedule)) {
                continue;
            }

            $enabled = filter_var($daySchedule['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $allDay = $enabled && filter_var($daySchedule['all_day'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $slots = [];

            if ($enabled && ! $allDay) {
                $slots = collect($daySchedule['slots'] ?? [])
                    ->filter(fn (mixed $slot): bool => is_array($slot))
                    ->map(fn (array $slot): array => [
                        'from' => (string) ($slot['from'] ?? ''),
                        'to' => (string) ($slot['to'] ?? ''),
                    ])
                    ->values()
                    ->all();
            }

            $normalized[$day] = [
                'enabled' => $enabled,
                'all_day' => $allDay,
                'slots' => $slots,
            ];
        }

        return $normalized;
    }

    /**
     * @return array<int, array{key: string, label: string, enabled: bool, all_day: bool, status_label: string, status_color: string, slots: array<int, string>, empty_label: string}>
     */
    public static function readOnlyDays(mixed $schedule): array
    {
        $normalized = self::normalize($schedule);

        return collect(self::dayLabels())
            ->map(function (string $label, string $key) use ($normalized): array {
                $day = $normalized[$key];

                if (! $day['enabled']) {
                    return [
                        'key' => $key,
                        'label' => $label,
                        'enabled' => false,
                        'all_day' => false,
                        'status_label' => __('admin.states.inactive'),
                        'status_color' => 'gray',
                        'slots' => [],
                        'empty_label' => __('admin.states.no_activity_day'),
                    ];
                }

                if ($day['all_day']) {
                    return [
                        'key' => $key,
                        'label' => $label,
                        'enabled' => true,
                        'all_day' => true,
                        'status_label' => __('admin.states.available'),
                        'status_color' => 'success',
                        'slots' => [__('admin.states.available_24_hours')],
                        'empty_label' => '',
                    ];
                }

                $slots = collect($day['slots'])
                    ->filter(fn (array $slot): bool => $slot['from'] !== '' && $slot['to'] !== '')
                    ->map(fn (array $slot): string => "{$slot['from']}-{$slot['to']}")
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'key' => $key,
                    'label' => $label,
                    'enabled' => true,
                    'all_day' => false,
                    'status_label' => __('admin.states.available'),
                    'status_color' => 'success',
                    'slots' => $slots,
                    'empty_label' => $slots === [] ? __('admin.states.no_operating_schedule') : '',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{path: string, message: string}>
     */
    public static function validationErrors(mixed $schedule): array
    {
        $errors = [];
        $normalized = self::normalize($schedule);

        foreach ($normalized as $day => $daySchedule) {
            if (! $daySchedule['enabled']) {
                continue;
            }

            if ($daySchedule['all_day']) {
                continue;
            }

            if ($daySchedule['slots'] === []) {
                $errors[] = [
                    'path' => "operating_schedule.{$day}.slots",
                    'message' => __('validation.operating_schedule_slot_required'),
                ];

                continue;
            }

            if (count($daySchedule['slots']) > 3) {
                $errors[] = [
                    'path' => "operating_schedule.{$day}.slots",
                    'message' => __('validation.operating_schedule_slot_limit'),
                ];
            }

            $ranges = [];

            foreach ($daySchedule['slots'] as $index => $slot) {
                $from = $slot['from'];
                $to = $slot['to'];

                if (! self::isStartHour($from)) {
                    $errors[] = [
                        'path' => "operating_schedule.{$day}.slots.{$index}.from",
                        'message' => __('validation.operating_schedule_hour'),
                    ];
                }

                if (! self::isEndHour($to)) {
                    $errors[] = [
                        'path' => "operating_schedule.{$day}.slots.{$index}.to",
                        'message' => __('validation.operating_schedule_hour'),
                    ];
                }

                if (! self::isStartHour($from) || ! self::isEndHour($to)) {
                    continue;
                }

                $fromHour = self::hourValue($from);
                $toHour = self::hourValue($to);

                if ($fromHour >= $toHour) {
                    $errors[] = [
                        'path' => "operating_schedule.{$day}.slots.{$index}.to",
                        'message' => __('validation.operating_schedule_same_day'),
                    ];

                    continue;
                }

                $ranges[] = [$fromHour, $toHour, $index];
            }

            usort($ranges, fn (array $left, array $right): int => $left[0] <=> $right[0]);

            for ($index = 1; $index < count($ranges); $index++) {
                if ($ranges[$index][0] < $ranges[$index - 1][1]) {
                    $errors[] = [
                        'path' => "operating_schedule.{$day}.slots.{$ranges[$index][2]}.from",
                        'message' => __('validation.operating_schedule_overlap'),
                    ];
                }
            }
        }

        return $errors;
    }

    public static function isStartHour(string $hour): bool
    {
        return preg_match('/^(?:0\d|1\d|2[0-3]):00$/', $hour) === 1;
    }

    public static function isEndHour(string $hour): bool
    {
        return $hour === '24:00' || self::isStartHour($hour);
    }

    private static function hourValue(string $hour): int
    {
        return $hour === '24:00' ? 24 : (int) substr($hour, 0, 2);
    }
}
