<?php

namespace App\Support;

use App\Models\ApplicationSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use LogicException;

class MaintenanceModeManager
{
    public const KEY = 'maintenance';

    public const CHECK_INTERVAL_MS = 120000;

    private ?bool $settingsTableExists = null;

    /**
     * @var array<int, string>
     */
    private const BYPASS_ROLES = ['super_admin', 'admin', 'operator'];

    /**
     * @var array<int, string>
     */
    private const MANAGER_ROLES = ['super_admin', 'admin'];

    public function isEnabled(): bool
    {
        return (bool) data_get($this->setting()?->value, 'enabled', false);
    }

    public function canBypass(?User $user): bool
    {
        return $user?->hasAnyRole(self::BYPASS_ROLES) ?? false;
    }

    public function canManage(?User $user): bool
    {
        return $user?->hasAnyRole(self::MANAGER_ROLES) ?? false;
    }

    public function setEnabled(bool $enabled, ?User $updatedByUser = null): ApplicationSetting
    {
        if (! $this->settingsTableExists()) {
            throw new LogicException('The application settings table has not been migrated.');
        }

        $setting = ApplicationSetting::query()->firstOrNew(['key' => self::KEY]);

        $setting->fill([
            'value' => [
                'enabled' => $enabled,
                'updated_at' => now()->toIso8601String(),
            ],
            'updated_by_user_id' => $updatedByUser?->id,
        ]);

        $setting->save();

        return $setting;
    }

    /**
     * @return array{enabled: bool, bypass: bool, can_manage: bool, check_interval_ms: int, status_url: string, maintenance_url: string}
     */
    public function sharedPayload(Request $request): array
    {
        $user = $request->user();

        return [
            'enabled' => $this->isEnabled(),
            'bypass' => $user instanceof User && $this->canBypass($user),
            'can_manage' => $user instanceof User && $this->canManage($user),
            'check_interval_ms' => self::CHECK_INTERVAL_MS,
            'status_url' => route('maintenance.status'),
            'maintenance_url' => route('maintenance.show'),
        ];
    }

    private function setting(): ?ApplicationSetting
    {
        if (! $this->settingsTableExists()) {
            return null;
        }

        return ApplicationSetting::query()
            ->where('key', self::KEY)
            ->first();
    }

    private function settingsTableExists(): bool
    {
        if ($this->settingsTableExists !== null) {
            return $this->settingsTableExists;
        }

        return $this->settingsTableExists = Schema::hasTable((new ApplicationSetting)->getTable());
    }
}
