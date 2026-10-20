<?php

namespace App\Domain\Publishing;

use App\Enums\AdTypeKind;
use App\Support\AdMarketplaceSettings;

/**
 * Derives the kind-specific pricing inputs (city arrays + package count) from a validated
 * publish/quote payload, so the store action and the live-quote endpoint stay in lockstep.
 */
class AdPricingInputs
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $pickupCityIds
     * @param  list<int>  $dropoffCityIds
     * @param  list<int>  $allocationCityIds
     */
    private function __construct(
        public readonly array $pickupCityIds,
        public readonly array $dropoffCityIds,
        public readonly array $allocationCityIds,
        public readonly int $totalAllocationQuantity,
        public readonly int $extraDeliveryPackages,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromValidated(AdTypeKind $kind, array $data, AdMarketplaceSettings $settings): self
    {
        $pickupLocations = $data['pickup_locations'] ?? [];
        $dropoffLocations = $data['dropoff_locations'] ?? [];
        $allocations = $data['city_allocations'] ?? [];

        $allocationCityIds = self::cityIds($allocations);
        $totalAllocationQuantity = (int) array_sum(array_map(
            fn (array $row): int => (int) ($row['quantity'] ?? 1),
            $allocations,
        ));

        $pickupCityIds = $kind === AdTypeKind::PickupList
            ? $allocationCityIds
            : self::cityIds($pickupLocations);

        $dropoffCityIds = match (true) {
            $kind === AdTypeKind::SingleDelivery => self::cityIds($dropoffLocations),
            $kind === AdTypeKind::PickupList => array_values(array_filter([(int) ($data['return_city_id'] ?? 0)])),
            $kind === AdTypeKind::CourierHourly => $allocationCityIds,
            $kind->usesCityAllocations() => $allocationCityIds,
            default => [],
        };

        // Only delivery-billing kinds incur extra-delivery packages beyond the included baseline;
        // hourly distribution cities carry no per-delivery quantity.
        $packageSize = max(1, $settings->extraDeliveryPackageCount());
        $billedDeliveries = $kind->usesCityAllocations() ? $totalAllocationQuantity : 0;
        $extraDeliveryPackages = $billedDeliveries > $settings->includedDeliveries()
            ? (int) ceil(($billedDeliveries - $settings->includedDeliveries()) / $packageSize)
            : 0;

        return new self(
            $pickupCityIds,
            $dropoffCityIds,
            $allocationCityIds,
            $totalAllocationQuantity,
            $extraDeliveryPackages,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<int>
     */
    private static function cityIds(array $rows): array
    {
        return array_values(array_map(
            fn (array $row): int => (int) $row['city_id'],
            array_filter($rows, fn (array $row): bool => isset($row['city_id'])),
        ));
    }
}
