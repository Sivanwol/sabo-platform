<?php

namespace App\Grpc;

/**
 * Ad pricing and marketplace writes. Each one purges the `ads` cache tag after the domain accepts it.
 */
final class MarketplaceWriteGateway
{
    public function __construct(
        private readonly DomainGateway $domain,
        private readonly PlatformApiGateway $platformApi,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return $this->domain->staffMarketplace('GetSettings')['values'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function saveSettings(array $values): array
    {
        $result = $this->domain->staffMarketplace('SaveSettings', ['values' => (object) $values]);
        $this->platformApi->invalidateTags(['ads']);

        return $result['values'] ?? [];
    }

    /**
     * @param  list<int>  $pickupCityIds
     * @param  list<int>  $dropoffCityIds
     * @return array{total: int, total_ils: float, components: array<string, int>}
     */
    public function simulate(string $kind, array $pickupCityIds, array $dropoffCityIds, int $extraDeliveryPackages = 0): array
    {
        $quote = $this->domain->staffMarketplace('SimulatePricing', [
            'kind' => $kind,
            'pickup_city_ids' => $pickupCityIds,
            'dropoff_city_ids' => $dropoffCityIds,
            'extra_delivery_packages' => $extraDeliveryPackages,
        ]);

        return [
            'total' => (int) ($quote['total'] ?? 0),
            'total_ils' => (float) ($quote['total_ils'] ?? 0),
            'components' => (array) ($quote['components'] ?? []),
        ];
    }

    /**
     * @param  string  $action  suspend, remove or promote
     * @return array<string, mixed>
     */
    public function moderateAd(string $id, string $action, string $reason = ''): array
    {
        $result = $this->domain->staffMarketplace('ModerateAd', ['id' => $id, 'action' => $action, 'reason' => $reason]);
        $this->platformApi->invalidateTags(['ads']);

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function improveAdText(string $id): array
    {
        $result = $this->domain->staffMarketplace('ImproveAdText', ['id' => $id]);
        $this->platformApi->invalidateTags(['ads']);

        return $result;
    }

    /**
     * Domain checks and audits the download, platform-api signs the link.
     */
    public function exportDownloadUrl(string $id): string
    {
        $export = $this->domain->staffMarketplace('AuthorizeExportDownload', ['id' => $id]);

        return $this->platformApi->signFileUrl((string) ($export['file_id'] ?? ''));
    }
}
