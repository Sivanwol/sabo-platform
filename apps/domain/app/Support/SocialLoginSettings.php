<?php

namespace App\Support;

use App\Models\ApplicationSetting;
use Illuminate\Support\Facades\Schema;

class SocialLoginSettings
{
    public const KEY = 'auth.social_login';

    public function enabled(): bool
    {
        $stored = $this->storedValue();

        if (array_key_exists('enabled', $stored)) {
            return (bool) $stored['enabled'];
        }

        return (bool) config('services.social_login_enabled', false);
    }

    public function setEnabled(bool $enabled, mixed $updatedBy = null): ApplicationSetting
    {
        $setting = ApplicationSetting::query()->firstOrNew(['key' => self::KEY]);
        $setting->value = ['enabled' => $enabled];
        $setting->updated_by_user_id = $updatedBy?->id;
        $setting->save();

        return $setting;
    }

    /**
     * @return array<string, mixed>
     */
    private function storedValue(): array
    {
        if (! Schema::hasTable((new ApplicationSetting)->getTable())) {
            return [];
        }

        return ApplicationSetting::query()->where('key', self::KEY)->first()?->value ?? [];
    }
}
