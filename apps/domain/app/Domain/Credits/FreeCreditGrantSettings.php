<?php

namespace App\Domain\Credits;

use App\Models\ApplicationSetting;
use App\Models\User;
use App\Support\ScheduleFrequency;
use Illuminate\Support\Carbon;
use Throwable;

class FreeCreditGrantSettings
{
    public const KEY = 'credits.free_grant';

    /**
     * @return array{enabled: bool, credits: int, frequency: string, exclude_payment_problems: bool, last_run_at: string|null, next_expected_run_at: string|null, last_granted_count: int, last_skipped_count: int, last_failure: string|null}
     */
    public function values(): array
    {
        $setting = ApplicationSetting::query()->where('key', self::KEY)->first();
        $legacy = ApplicationSetting::query()->where('key', 'credits.monthly_free_amount')->first();
        $frequency = $this->normalizeFrequency((string) data_get($setting?->value, 'frequency', ScheduleFrequency::Monthly));
        $lastRunAt = data_get($setting?->value, 'last_run_at');

        return [
            'enabled' => (bool) data_get($setting?->value, 'enabled', true),
            'credits' => max(1, (int) data_get($setting?->value, 'credits', data_get($legacy?->value, 'credits', 120))),
            'frequency' => $frequency,
            'exclude_payment_problems' => (bool) data_get($setting?->value, 'exclude_payment_problems', true),
            'last_run_at' => is_string($lastRunAt) ? $lastRunAt : null,
            'next_expected_run_at' => $this->nextExpectedRunAt($frequency, is_string($lastRunAt) ? $lastRunAt : null),
            'last_granted_count' => (int) data_get($setting?->value, 'last_granted_count', 0),
            'last_skipped_count' => (int) data_get($setting?->value, 'last_skipped_count', 0),
            'last_failure' => data_get($setting?->value, 'last_failure'),
        ];
    }

    public function enabled(): bool
    {
        return $this->values()['enabled'];
    }

    public function credits(): int
    {
        return $this->values()['credits'];
    }

    public function frequency(): string
    {
        return $this->values()['frequency'];
    }

    public function excludePaymentProblems(): bool
    {
        return $this->values()['exclude_payment_problems'];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, ?User $updatedBy = null): ApplicationSetting
    {
        $setting = ApplicationSetting::query()->firstOrNew(['key' => self::KEY]);
        $setting->fill([
            'value' => [
                ...$this->runtimeValues(),
                'enabled' => (bool) ($values['enabled'] ?? true),
                'credits' => max(1, (int) ($values['credits'] ?? 120)),
                'frequency' => $this->normalizeFrequency((string) ($values['frequency'] ?? ScheduleFrequency::Monthly)),
                'exclude_payment_problems' => (bool) ($values['exclude_payment_problems'] ?? true),
            ],
            'updated_by_user_id' => $updatedBy?->id,
        ]);
        $setting->save();

        return $setting;
    }

    public function recordRun(int $granted, int $skipped): void
    {
        $this->mergeRuntimeValues([
            'last_run_at' => now()->toIso8601String(),
            'last_granted_count' => $granted,
            'last_skipped_count' => $skipped,
            'last_failure' => null,
        ]);
    }

    public function recordFailure(Throwable $exception): void
    {
        $this->mergeRuntimeValues([
            'last_run_at' => now()->toIso8601String(),
            'last_failure' => str($exception->getMessage())->limit(500)->toString(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function runtimeValues(): array
    {
        $setting = ApplicationSetting::query()->where('key', self::KEY)->first();

        return collect((array) $setting?->value)
            ->only(['last_run_at', 'last_granted_count', 'last_skipped_count', 'last_failure'])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function mergeRuntimeValues(array $values): void
    {
        $setting = ApplicationSetting::query()->firstOrNew(['key' => self::KEY]);
        $setting->fill([
            'value' => [
                ...$this->values(),
                ...$values,
            ],
        ]);
        $setting->save();
    }

    private function nextExpectedRunAt(string $frequency, ?string $lastRunAt): ?string
    {
        if ($lastRunAt === null) {
            return null;
        }

        $lastRun = rescue(fn () => Carbon::parse($lastRunAt), report: false);

        if (! $lastRun instanceof Carbon) {
            return null;
        }

        return match ($frequency) {
            ScheduleFrequency::EveryTenMinutes => $lastRun->copy()->addMinutes(10)->toIso8601String(),
            ScheduleFrequency::Daily => $lastRun->copy()->addDay()->toIso8601String(),
            default => $lastRun->copy()->addMonthNoOverflow()->toIso8601String(),
        };
    }

    private function normalizeFrequency(string $frequency): string
    {
        if (in_array($frequency, ScheduleFrequency::grantFrequencies(), true)) {
            return $frequency;
        }

        return ScheduleFrequency::Monthly;
    }
}
