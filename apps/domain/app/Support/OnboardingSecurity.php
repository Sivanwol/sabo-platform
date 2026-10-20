<?php

namespace App\Support;

use App\Models\ApplicationSetting;

class OnboardingSecurity
{
    public const SETTING_KEY = 'secure_onboarding_enabled';

    public function enabled(): bool
    {
        $setting = ApplicationSetting::query()
            ->where('key', self::SETTING_KEY)
            ->first();

        if ($setting !== null) {
            return (bool) ($setting->value['enabled'] ?? false);
        }

        return (bool) config('onboarding.secure_enabled', false);
    }

    public function requiresVerification(): bool
    {
        return $this->enabled();
    }

    public function markEnabled(bool $enabled): void
    {
        ApplicationSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => ['enabled' => $enabled]],
        );
    }
}
