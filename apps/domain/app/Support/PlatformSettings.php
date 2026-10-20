<?php

namespace App\Support;

use App\Models\ApplicationSetting;
use Illuminate\Support\Facades\Schema;

class PlatformSettings
{
    public const KEY = 'platform.general';

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        $values = $this->storedValues();

        return [
            'site_name' => filled($values['site_name'] ?? null) ? (string) $values['site_name'] : config('app.name', 'Sabo'),
            'site_description' => filled($values['site_description'] ?? null) ? (string) $values['site_description'] : 'שוק משלוחים לעסקים ושליחים.',
            'seo_tags' => filled($values['seo_tags'] ?? null) ? (string) $values['seo_tags'] : '',
            // File ids, not URLs. platform-api signs the URLs.
            'logo_file_id' => filled($values['logo_file_id'] ?? null) ? (string) $values['logo_file_id'] : null,
            'footer_text' => filled($values['footer_text'] ?? null) ? (string) $values['footer_text'] : 'פלטפורמה לחיבור בין עסקים לשליחים.',
            'footer_link_label' => filled($values['footer_link_label'] ?? null) ? (string) $values['footer_link_label'] : 'Built by DevCo',
            'footer_link_url' => filled($values['footer_link_url'] ?? null) ? (string) $values['footer_link_url'] : 'http://www.devco-solution.online/',
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, mixed $updatedBy = null): ApplicationSetting
    {
        $setting = ApplicationSetting::query()->firstOrNew(['key' => self::KEY]);
        $setting->value = [
            'site_name' => trim((string) ($values['site_name'] ?? '')),
            'site_description' => trim((string) ($values['site_description'] ?? '')),
            'seo_tags' => trim((string) ($values['seo_tags'] ?? '')),
            'logo_file_id' => $values['logo_file_id'] ?? null,
            'footer_text' => trim((string) ($values['footer_text'] ?? '')),
            'footer_link_label' => trim((string) ($values['footer_link_label'] ?? '')),
            'footer_link_url' => trim((string) ($values['footer_link_url'] ?? '')),
        ];
        $setting->updated_by_user_id = $updatedBy?->id;
        $setting->save();

        return $setting;
    }

    /**
     * @return array<string, mixed>
     */
    private function storedValues(): array
    {
        if (! Schema::hasTable((new ApplicationSetting)->getTable())) {
            return [];
        }

        return ApplicationSetting::query()->where('key', self::KEY)->first()?->value ?? [];
    }
}
