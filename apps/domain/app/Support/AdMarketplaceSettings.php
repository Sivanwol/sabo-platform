<?php

namespace App\Support;

use App\Enums\AdTypeKind;
use App\Enums\VehicleType;
use App\Models\ApplicationSetting;
use App\Models\User;

class AdMarketplaceSettings
{
    public const KEY = 'ads.marketplace';

    /**
     * @return array{
     *     lifetime_days: int,
     *     max_extensions: int,
     *     extend_warn_hours: int,
     *     applicant_initial_visible: int,
     *     applicant_max_viewable: int,
     *     buy_more_applicant_count: int,
     *     buy_more_applicant_credits: int,
     *     applicant_window_days: int,
     *     buy_more_window_days_count: int,
     *     buy_more_window_days_credits: int,
     *     credit_to_ils_rate: int,
     *     vat_percent: int,
     *     default_city_credits: int,
     *     extra_destination_credits: int,
     *     extra_pickup_credits: int,
     *     included_deliveries: int,
     *     extra_delivery_package_count: int,
     *     extra_delivery_package_credits: int,
     *     vehicle_credits: array<string, int>,
     *     ad_type_base_credits: array<string, int>
     * }
     */
    public function values(): array
    {
        $stored = (array) (ApplicationSetting::query()->where('key', self::KEY)->first()?->value ?? []);

        return [
            'lifetime_days' => $this->positiveInt($stored, 'lifetime_days', 3),
            'max_extensions' => $this->nonNegativeInt($stored, 'max_extensions', 2),
            'extend_warn_hours' => $this->positiveInt($stored, 'extend_warn_hours', 2),
            'applicant_initial_visible' => $this->positiveInt($stored, 'applicant_initial_visible', 10),
            'applicant_max_viewable' => $this->positiveInt($stored, 'applicant_max_viewable', 50),
            'buy_more_applicant_count' => $this->positiveInt($stored, 'buy_more_applicant_count', 5),
            'buy_more_applicant_credits' => $this->nonNegativeInt($stored, 'buy_more_applicant_credits', 20),
            'applicant_window_days' => $this->positiveInt($stored, 'applicant_window_days', 3),
            'buy_more_window_days_count' => $this->positiveInt($stored, 'buy_more_window_days_count', 3),
            'buy_more_window_days_credits' => $this->nonNegativeInt($stored, 'buy_more_window_days_credits', 15),
            'credit_to_ils_rate' => $this->positiveInt($stored, 'credit_to_ils_rate', 1),
            'vat_percent' => $this->nonNegativeInt($stored, 'vat_percent', 18),
            'default_city_credits' => $this->nonNegativeInt($stored, 'default_city_credits', 10),
            'extra_destination_credits' => $this->nonNegativeInt($stored, 'extra_destination_credits', 10),
            'extra_pickup_credits' => $this->nonNegativeInt($stored, 'extra_pickup_credits', 10),
            'included_deliveries' => $this->nonNegativeInt($stored, 'included_deliveries', 4),
            'extra_delivery_package_count' => $this->positiveInt($stored, 'extra_delivery_package_count', 5),
            'extra_delivery_package_credits' => $this->nonNegativeInt($stored, 'extra_delivery_package_credits', 20),
            'vehicle_credits' => $this->mergeCreditMap($this->defaultVehicleCredits(), $stored['vehicle_credits'] ?? []),
            'ad_type_base_credits' => $this->mergeCreditMap($this->defaultAdTypeBaseCredits(), $stored['ad_type_base_credits'] ?? []),
        ];
    }

    public function lifetimeDays(): int
    {
        return $this->values()['lifetime_days'];
    }

    public function maxExtensions(): int
    {
        return $this->values()['max_extensions'];
    }

    public function extendWarnHours(): int
    {
        return $this->values()['extend_warn_hours'];
    }

    public function applicantInitialVisible(): int
    {
        return $this->values()['applicant_initial_visible'];
    }

    public function applicantMaxViewable(): int
    {
        return $this->values()['applicant_max_viewable'];
    }

    public function buyMoreApplicantCount(): int
    {
        return $this->values()['buy_more_applicant_count'];
    }

    public function buyMoreApplicantCredits(): int
    {
        return $this->values()['buy_more_applicant_credits'];
    }

    public function applicantWindowDays(): int
    {
        return $this->values()['applicant_window_days'];
    }

    public function buyMoreWindowDaysCount(): int
    {
        return $this->values()['buy_more_window_days_count'];
    }

    public function buyMoreWindowDaysCredits(): int
    {
        return $this->values()['buy_more_window_days_credits'];
    }

    public function creditToIlsRate(): int
    {
        return $this->values()['credit_to_ils_rate'];
    }

    public function vatPercent(): int
    {
        return $this->values()['vat_percent'];
    }

    public function includedDeliveries(): int
    {
        return $this->values()['included_deliveries'];
    }

    public function defaultCityCredits(): int
    {
        return $this->values()['default_city_credits'];
    }

    public function extraDestinationCredits(): int
    {
        return $this->values()['extra_destination_credits'];
    }

    public function extraPickupCredits(): int
    {
        return $this->values()['extra_pickup_credits'];
    }

    public function extraDeliveryPackageCount(): int
    {
        return $this->values()['extra_delivery_package_count'];
    }

    public function extraDeliveryPackageCredits(): int
    {
        return $this->values()['extra_delivery_package_credits'];
    }

    public function vehicleCreditFor(string $slug): int
    {
        return (int) ($this->values()['vehicle_credits'][$slug] ?? 0);
    }

    public function adTypeBaseCreditFor(AdTypeKind|string $kind): int
    {
        $key = $kind instanceof AdTypeKind ? $kind->value : $kind;

        return (int) ($this->values()['ad_type_base_credits'][$key] ?? 0);
    }

    /**
     * Convert a credit amount to its shekel value using the configured rate (1 ILS = N credits).
     */
    public function creditsToIls(int $credits): float
    {
        $rate = max(1, $this->creditToIlsRate());

        return round($credits / $rate, 2);
    }

    /**
     * Break an advertiser-entered price (in minor units) into net/VAT/gross for display.
     *
     * VAT here is informational only: the advertiser pays the courier directly, the flag merely
     * records whether the entered figure already includes VAT.
     *
     * @return array{net: int, vat: int, gross: int}
     */
    public function vatBreakdown(int $amountMinor, bool $includesVat): array
    {
        $percent = max(0, $this->vatPercent());

        if ($percent === 0) {
            return ['net' => $amountMinor, 'vat' => 0, 'gross' => $amountMinor];
        }

        if ($includesVat) {
            $net = (int) round($amountMinor / (1 + $percent / 100));

            return ['net' => $net, 'vat' => $amountMinor - $net, 'gross' => $amountMinor];
        }

        $vat = (int) round($amountMinor * $percent / 100);

        return ['net' => $amountMinor, 'vat' => $vat, 'gross' => $amountMinor + $vat];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, ?User $updatedBy = null): ApplicationSetting
    {
        $merged = [...$this->values(), ...$values];

        $setting = ApplicationSetting::query()->firstOrNew(['key' => self::KEY]);
        $setting->fill([
            'value' => $this->sanitize($merged),
            'updated_by_user_id' => $updatedBy?->id,
        ]);
        $setting->save();

        return $setting;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        return [
            'lifetime_days' => max(1, (int) ($values['lifetime_days'] ?? 3)),
            'max_extensions' => max(0, (int) ($values['max_extensions'] ?? 2)),
            'extend_warn_hours' => max(1, (int) ($values['extend_warn_hours'] ?? 2)),
            'applicant_initial_visible' => max(1, (int) ($values['applicant_initial_visible'] ?? 10)),
            'applicant_max_viewable' => max(1, (int) ($values['applicant_max_viewable'] ?? 50)),
            'buy_more_applicant_count' => max(1, (int) ($values['buy_more_applicant_count'] ?? 5)),
            'buy_more_applicant_credits' => max(0, (int) ($values['buy_more_applicant_credits'] ?? 20)),
            'applicant_window_days' => max(1, (int) ($values['applicant_window_days'] ?? 3)),
            'buy_more_window_days_count' => max(1, (int) ($values['buy_more_window_days_count'] ?? 3)),
            'buy_more_window_days_credits' => max(0, (int) ($values['buy_more_window_days_credits'] ?? 15)),
            'credit_to_ils_rate' => max(1, (int) ($values['credit_to_ils_rate'] ?? 1)),
            'vat_percent' => max(0, (int) ($values['vat_percent'] ?? 18)),
            'default_city_credits' => max(0, (int) ($values['default_city_credits'] ?? 10)),
            'extra_destination_credits' => max(0, (int) ($values['extra_destination_credits'] ?? 10)),
            'extra_pickup_credits' => max(0, (int) ($values['extra_pickup_credits'] ?? 10)),
            'included_deliveries' => max(0, (int) ($values['included_deliveries'] ?? 4)),
            'extra_delivery_package_count' => max(1, (int) ($values['extra_delivery_package_count'] ?? 5)),
            'extra_delivery_package_credits' => max(0, (int) ($values['extra_delivery_package_credits'] ?? 20)),
            'vehicle_credits' => $this->mergeCreditMap($this->defaultVehicleCredits(), $values['vehicle_credits'] ?? []),
            'ad_type_base_credits' => $this->mergeCreditMap($this->defaultAdTypeBaseCredits(), $values['ad_type_base_credits'] ?? []),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function defaultVehicleCredits(): array
    {
        return [
            VehicleType::BicycleScooter->value => 5,
            VehicleType::Motorcycle->value => 8,
            VehicleType::PrivateCar->value => 12,
            VehicleType::SmallCommercial->value => 20,
            VehicleType::LargeCommercial->value => 30,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function defaultAdTypeBaseCredits(): array
    {
        return [
            AdTypeKind::SingleDelivery->value => 10,
            AdTypeKind::DeliveryList->value => 20,
            AdTypeKind::PickupList->value => 20,
            AdTypeKind::CourierHourly->value => 30,
            AdTypeKind::CourierPerDelivery->value => 30,
        ];
    }

    /**
     * @param  array<string, int>  $defaults
     * @return array<string, int>
     */
    private function mergeCreditMap(array $defaults, mixed $overrides): array
    {
        if (! is_array($overrides)) {
            return $defaults;
        }

        foreach ($overrides as $key => $value) {
            if (array_key_exists($key, $defaults) && is_numeric($value)) {
                $defaults[$key] = max(0, (int) $value);
            }
        }

        return $defaults;
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    private function positiveInt(array $stored, string $key, int $default): int
    {
        $value = (int) ($stored[$key] ?? $default);

        return $value >= 1 ? $value : $default;
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    private function nonNegativeInt(array $stored, string $key, int $default): int
    {
        $value = $stored[$key] ?? $default;

        return is_numeric($value) && (int) $value >= 0 ? (int) $value : $default;
    }
}
