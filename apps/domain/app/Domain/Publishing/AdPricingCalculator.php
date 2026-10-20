<?php

namespace App\Domain\Publishing;

use App\Enums\AdTypeKind;
use App\Models\AdPricingRule;
use App\Models\ApplicationSetting;
use App\Models\CityCreditPrice;
use App\Models\PublishedAd;
use App\Support\AdMarketplaceSettings;

class AdPricingCalculator
{
    /**
     * Additive credit quote for the type-driven publish flow.
     *
     * total = ad_type base + per-city credits (pickup + dropoff) + vehicle add-on (max selected)
     *       + extra pickup/destination add-ons (per location beyond the first) + extra-delivery packages.
     *
     * @param  array<int, int>  $pickupCityIds
     * @param  array<int, int>  $dropoffCityIds
     * @param  array<int, string>  $vehicleTypes
     * @return array{total: int, total_ils: float, components: array<string, int>}
     */
    public function quoteForKind(
        AdTypeKind $kind,
        ?int $adTypeId,
        array $pickupCityIds,
        array $dropoffCityIds,
        array $vehicleTypes,
        int $extraDeliveryPackages = 0,
    ): array {
        $settings = app(AdMarketplaceSettings::class);
        $defaultCityCredits = $settings->defaultCityCredits();

        $components = [
            'ad_type_base' => $settings->adTypeBaseCreditFor($kind),
            'pickup_cities' => $this->locationCredits($pickupCityIds, 'pickup_credits', $defaultCityCredits),
            'dropoff_cities' => $this->locationCredits($dropoffCityIds, 'dropoff_credits', $defaultCityCredits),
            'vehicle_addon' => $this->maxVehicleCredits($vehicleTypes),
            'extra_pickups' => max(0, count($pickupCityIds) - 1) * $settings->extraPickupCredits(),
            'extra_destinations' => max(0, count($dropoffCityIds) - 1) * $settings->extraDestinationCredits(),
            'delivery_packages' => max(0, $extraDeliveryPackages) * $settings->extraDeliveryPackageCredits(),
        ];

        $total = (int) array_sum($components);

        return [
            'total' => $total,
            'total_ils' => $settings->creditsToIls($total),
            'components' => $components,
        ];
    }

    /**
     * @param  array<int, int>  $pickupCityIds
     * @param  array<int, int>  $dropoffCityIds
     * @param  array<int, string>  $vehicleTypes
     * @param  array<int, int>  $cargoTypeIds
     * @return array{total: int, components: array<string, mixed>}
     */
    public function quote(
        array $pickupCityIds,
        array $dropoffCityIds,
        array $vehicleTypes,
        int $liveDays,
        ?int $adTypeId = null,
        array $cargoTypeIds = [],
        int $deliveryCount = 1,
    ): array {
        $defaults = $this->defaults();
        $pickupCredits = $this->locationCredits($pickupCityIds, 'pickup_credits', (int) $defaults['pickup_credits']);
        $dropoffCredits = $this->locationCredits($dropoffCityIds, 'dropoff_credits', (int) $defaults['dropoff_credits']);
        $vehicleCredits = $this->maxVehicleCredits($vehicleTypes);
        $liveDayCredits = max(1, $liveDays) * (int) $defaults['live_day_credits'];
        $adTypeCredits = $this->adTypeCredits($adTypeId);
        $cargoTypeCredits = $this->cargoTypeCredits($cargoTypeIds);
        $deliveryCountCredits = max(1, $deliveryCount) * (int) $defaults['delivery_count_credits'];

        $components = [
            'pickup_locations' => $pickupCredits,
            'dropoff_locations' => $dropoffCredits,
            'vehicle_max' => $vehicleCredits,
            'live_days' => $liveDayCredits,
            'ad_type' => $adTypeCredits,
            'cargo_types' => $cargoTypeCredits,
            'delivery_count' => $deliveryCountCredits,
        ];

        return [
            'total' => array_sum($components),
            'components' => $components,
        ];
    }

    /**
     * @return array{total: int, components: array<string, mixed>}
     */
    public function quotePublishedAd(PublishedAd $publishedAd): array
    {
        return $this->quote(
            $publishedAd->pickupLocations()->pluck('city_id')->map(fn (mixed $id): int => (int) $id)->all(),
            $publishedAd->destinationLocations()->pluck('city_id')->map(fn (mixed $id): int => (int) $id)->all(),
            $publishedAd->allowed_vehicle_types ?? [],
            (int) $publishedAd->live_days,
            $publishedAd->ad_type_id,
            $publishedAd->cargoItems()->whereNotNull('cargo_type_id')->pluck('cargo_type_id')->map(fn (mixed $id): int => (int) $id)->all(),
            (int) $publishedAd->delivery_count,
        );
    }

    /**
     * @param  array<int, int>  $cityIds
     */
    private function locationCredits(array $cityIds, string $column, int $fallback): int
    {
        if ($cityIds === []) {
            return $fallback;
        }

        $prices = CityCreditPrice::query()
            ->whereIn('city_id', $cityIds)
            ->get()
            ->keyBy('city_id');

        return collect($cityIds)
            ->sum(fn (int $cityId): int => (int) ($prices->get($cityId)?->{$column} ?? $fallback));
    }

    /**
     * @param  array<int, string>  $vehicleTypes
     */
    private function maxVehicleCredits(array $vehicleTypes): int
    {
        if ($vehicleTypes === []) {
            return 0;
        }

        return (int) AdPricingRule::query()
            ->where('component', 'vehicle')
            ->where('is_active', true)
            ->whereIn('vehicle_type', $vehicleTypes)
            ->max('credits');
    }

    private function adTypeCredits(?int $adTypeId): int
    {
        if ($adTypeId === null) {
            return 0;
        }

        return (int) AdPricingRule::query()
            ->where('component', 'ad_type')
            ->where('is_active', true)
            ->where('ad_type_id', $adTypeId)
            ->value('credits');
    }

    /**
     * @param  array<int, int>  $cargoTypeIds
     */
    private function cargoTypeCredits(array $cargoTypeIds): int
    {
        if ($cargoTypeIds === []) {
            return 0;
        }

        $prices = AdPricingRule::query()
            ->where('component', 'cargo_type')
            ->where('is_active', true)
            ->whereIn('cargo_type_id', $cargoTypeIds)
            ->pluck('credits', 'cargo_type_id');

        return collect($cargoTypeIds)
            ->sum(fn (int $cargoTypeId): int => (int) ($prices->get($cargoTypeId) ?? 0));
    }

    /**
     * @return array{pickup_credits: int, dropoff_credits: int, live_day_credits: int, delivery_count_credits: int}
     */
    private function defaults(): array
    {
        $setting = ApplicationSetting::query()->where('key', 'ad_pricing.defaults')->first();
        $rules = AdPricingRule::query()
            ->whereIn('key', [
                'default-pickup-location',
                'default-dropoff-location',
                'default-live-day',
                'default-delivery-count',
            ])
            ->where('is_active', true)
            ->pluck('credits', 'key');

        return [
            'pickup_credits' => (int) ($rules->get('default-pickup-location') ?? data_get($setting?->value, 'pickup_credits', 10)),
            'dropoff_credits' => (int) ($rules->get('default-dropoff-location') ?? data_get($setting?->value, 'dropoff_credits', 10)),
            'live_day_credits' => (int) ($rules->get('default-live-day') ?? data_get($setting?->value, 'live_day_credits', 5)),
            'delivery_count_credits' => (int) ($rules->get('default-delivery-count') ?? data_get($setting?->value, 'delivery_count_credits', 1)),
        ];
    }
}
