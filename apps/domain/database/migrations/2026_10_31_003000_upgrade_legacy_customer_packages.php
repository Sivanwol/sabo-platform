<?php

use App\Models\ApplicationSetting;
use App\Support\MarketingHomeSettings;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $setting = ApplicationSetting::query()
            ->where('key', MarketingHomeSettings::KEY)
            ->first();

        if ($setting === null) {
            return;
        }

        $value = is_array($setting->value) ? $setting->value : [];
        $customerPackages = $value['customer_packages'] ?? [];

        if (! MarketingHomeSettings::needsFigmaCustomerPackages($customerPackages)) {
            return;
        }

        $value['customer_packages'] = MarketingHomeSettings::figmaCustomerPackages();

        $section = is_array($value['packages_section'] ?? null) ? $value['packages_section'] : [];
        $value['packages_section'] = array_merge(
            MarketingHomeSettings::PACKAGES_SECTION_DEFAULTS,
            array_filter(
                $section,
                static fn (mixed $item): bool => is_string($item) && trim($item) !== '',
            ),
        );
        $value['packages_section']['default_period'] = 'monthly';

        $setting->value = $value;
        $setting->save();
    }

    public function down(): void
    {
        // Irreversible: legacy 990 ILS placeholder must not return.
    }
};
