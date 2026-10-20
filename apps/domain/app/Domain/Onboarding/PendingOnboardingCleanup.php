<?php

namespace App\Domain\Onboarding;

use App\Models\ApplicationSetting;
use App\Models\User;
use App\Support\ScheduleFrequency;
use Illuminate\Database\Eloquent\Builder;

class PendingOnboardingCleanup
{
    public const KEY = 'onboarding.pending_cleanup';

    /**
     * @return array{enabled: bool, older_than_days: int, frequency: string}
     */
    public function values(): array
    {
        $setting = ApplicationSetting::query()->where('key', self::KEY)->first();

        return [
            'enabled' => (bool) data_get($setting?->value, 'enabled', true),
            'older_than_days' => max(1, (int) data_get($setting?->value, 'older_than_days', 14)),
            'frequency' => $this->normalizeFrequency((string) data_get($setting?->value, 'frequency', ScheduleFrequency::Weekly)),
        ];
    }

    public function enabled(): bool
    {
        return $this->values()['enabled'];
    }

    public function olderThanDays(): int
    {
        return $this->values()['older_than_days'];
    }

    public function frequency(): string
    {
        return $this->values()['frequency'];
    }

    public function stalePendingUsersQuery(): Builder
    {
        return User::query()
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->whereIn('name', ['super_admin', 'admin', 'operator']))
            ->where('status', 'pending')
            ->whereNull('onboarding_completed_at')
            ->where('created_at', '<=', now()->subDays($this->olderThanDays()));
    }

    public function deleteStaleUsers(): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        $deleted = 0;

        $this->stalePendingUsersQuery()
            ->orderBy('id')
            ->chunkById(100, function ($users) use (&$deleted): void {
                foreach ($users as $user) {
                    /** @var User $user */
                    $user->delete();
                    $deleted++;
                }
            });

        return $deleted;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, ?User $updatedBy = null): ApplicationSetting
    {
        $setting = ApplicationSetting::query()->firstOrNew(['key' => self::KEY]);
        $setting->fill([
            'value' => [
                'enabled' => (bool) ($values['enabled'] ?? true),
                'older_than_days' => max(1, (int) ($values['older_than_days'] ?? 14)),
                'frequency' => $this->normalizeFrequency((string) ($values['frequency'] ?? ScheduleFrequency::Weekly)),
            ],
            'updated_by_user_id' => $updatedBy?->id,
        ]);
        $setting->save();

        return $setting;
    }

    private function normalizeFrequency(string $frequency): string
    {
        if (in_array($frequency, ScheduleFrequency::cleanupFrequencies(), true)) {
            return $frequency;
        }

        return ScheduleFrequency::Weekly;
    }
}
