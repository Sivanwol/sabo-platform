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
        $contact = $this->contactFrom($values);

        return [
            'site_name' => filled($values['site_name'] ?? null) ? (string) $values['site_name'] : config('app.name', 'Sabo'),
            'site_description' => filled($values['site_description'] ?? null) ? (string) $values['site_description'] : 'שוק משלוחים לעסקים ושליחים.',
            'seo_tags' => filled($values['seo_tags'] ?? null) ? (string) $values['seo_tags'] : '',
            // File ids, not URLs. platform-api signs the URLs.
            'logo_file_id' => filled($values['logo_file_id'] ?? null) ? (string) $values['logo_file_id'] : null,
            'default_og_image' => filled($values['default_og_image'] ?? null) ? (string) $values['default_og_image'] : null,
            'twitter_handle' => filled($values['twitter_handle'] ?? null) ? (string) $values['twitter_handle'] : null,
            'footer_text' => filled($values['footer_text'] ?? null) ? (string) $values['footer_text'] : 'פלטפורמה לחיבור בין עסקים לשליחים.',
            'footer_link_label' => filled($values['footer_link_label'] ?? null) ? (string) $values['footer_link_label'] : 'Built by DevCo',
            'footer_link_url' => filled($values['footer_link_url'] ?? null) ? (string) $values['footer_link_url'] : 'http://www.devco-solution.online/',
            'contact_email' => $contact['email'],
            'contact_phone' => $contact['phone'],
            'contact_whatsapp' => $contact['whatsapp'],
        ];
    }

    /**
     * Subset platform-api needs to build document head defaults.
     *
     * @return array{
     *     site_name: string,
     *     site_description: string,
     *     logo_file_id: string|null,
     *     default_og_image: string|null,
     *     twitter_handle: string|null,
     *     contact_email: string|null,
     *     contact_phone: string|null
     * }
     */
    public function headValues(): array
    {
        $values = $this->values();

        return [
            'site_name' => (string) $values['site_name'],
            'site_description' => (string) $values['site_description'],
            'logo_file_id' => $values['logo_file_id'],
            'default_og_image' => $values['default_og_image'],
            'twitter_handle' => $values['twitter_handle'],
            'contact_email' => $values['contact_email'],
            'contact_phone' => $values['contact_phone'],
        ];
    }

    /**
     * Site contact used by every marketing footer. Falls back to the old marketing-home
     * pair until general settings has been saved once.
     *
     * @return array{email: string|null, phone: string|null, whatsapp: string|null}
     */
    public function contact(): array
    {
        $values = $this->values();

        return [
            'email' => $values['contact_email'],
            'phone' => $values['contact_phone'],
            'whatsapp' => $values['contact_whatsapp'],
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
            'default_og_image' => $this->nullableString($values['default_og_image'] ?? null),
            'twitter_handle' => $this->nullableString($values['twitter_handle'] ?? null),
            'footer_text' => trim((string) ($values['footer_text'] ?? '')),
            'footer_link_label' => trim((string) ($values['footer_link_label'] ?? '')),
            'footer_link_url' => trim((string) ($values['footer_link_url'] ?? '')),
            'contact_email' => $this->nullableString($values['contact_email'] ?? null),
            'contact_phone' => $this->nullableString($values['contact_phone'] ?? null),
            'contact_whatsapp' => $this->nullableString($values['contact_whatsapp'] ?? null),
        ];
        $setting->updated_by_user_id = $updatedBy?->id;
        $setting->save();

        return $setting;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array{email: string|null, phone: string|null, whatsapp: string|null}
     */
    private function contactFrom(array $values): array
    {
        $email = $this->nullableString($values['contact_email'] ?? null);
        $phone = $this->nullableString($values['contact_phone'] ?? null);
        $whatsapp = $this->nullableString($values['contact_whatsapp'] ?? null);

        if ($email !== null || $phone !== null || $whatsapp !== null) {
            return ['email' => $email, 'phone' => $phone, 'whatsapp' => $whatsapp];
        }

        // ponytail: one-time bridge from the old marketing-home contact fields
        $legacy = app(MarketingHomeSettings::class)->values();

        return [
            'email' => $legacy['contact_email'],
            'phone' => $legacy['contact_phone'],
            'whatsapp' => $legacy['contact_phone'],
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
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
