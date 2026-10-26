<?php

namespace App\Grpc;

use App\Domain\Bots\Contracts\AdCopyGenerator;
use App\Domain\Bots\HebrewAdCopyGenerator;
use App\Domain\Publishing\AdPricingCalculator;
use App\Enums\AdTypeKind;
use App\Models\FulfillmentExport;
use App\Models\PublishedAd;
use App\Support\AdMarketplaceSettings;
use App\Support\CurrentStaffActor;
use App\Support\StaffAuthorizer;
use Illuminate\Support\Facades\App;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Ad pricing settings, the price simulator, ad moderation and lead export downloads.
 * Reads need any staff role; every write needs admin and above.
 * Plain table CRUD for the marketplace lives in StaffResourceService.
 */
final class MarketplaceHandler
{
    /** Display weight a promoted ad is lifted to. */
    private const PROMOTED_WEIGHT = 10;

    private const ACTIONS = ['suspend' => 'השהיה', 'remove' => 'הסרה', 'promote' => 'קידום'];

    public function __construct(
        private readonly AdMarketplaceSettings $settings = new AdMarketplaceSettings,
        private readonly AdPricingCalculator $calculator = new AdPricingCalculator,
        private readonly AdCopyGenerator $copy = new HebrewAdCopyGenerator,
        private readonly StaffAuthorizer $staff = new StaffAuthorizer,
    ) {}

    /**
     * @return array{values: array<string, mixed>}
     */
    public function getSettings(): array
    {
        $this->staff->requireStaff(CurrentStaffActor::require());

        return ['values' => $this->settings->values()];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{values: array<string, mixed>}
     */
    public function saveSettings(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $setting = $this->settings->save((array) ($payload['values'] ?? []), $actor);
        $this->staff->log($actor, 'marketplace.settings.saved', $setting);

        return ['values' => $this->settings->values()];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{total: int, total_ils: float, components: array<string, int>}
     */
    public function simulatePricing(array $payload): array
    {
        $this->staff->requireStaff(CurrentStaffActor::require());
        $kind = AdTypeKind::tryFrom((string) ($payload['kind'] ?? ''))
            ?? throw new ValidationFailed(errors: [['code' => 'invalid', 'message' => 'unknown ad type kind', 'field' => 'kind']]);

        return $this->calculator->quoteForKind(
            $kind,
            null,
            array_map('intval', (array) ($payload['pickup_city_ids'] ?? [])),
            array_map('intval', (array) ($payload['dropoff_city_ids'] ?? [])),
            array_map('strval', (array) ($payload['vehicle_types'] ?? [])),
            (int) ($payload['extra_delivery_packages'] ?? 0),
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string, weight: int, body: string}
     */
    public function moderateAd(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $action = (string) ($payload['action'] ?? '');
        $label = self::ACTIONS[$action]
            ?? throw new ValidationFailed(errors: [['code' => 'invalid', 'message' => 'action must be suspend, remove or promote', 'field' => 'action']]);
        $ad = $this->findAd($payload['id'] ?? null);

        $reason = trim((string) ($payload['reason'] ?? ''));
        $changes = match ($action) {
            'suspend' => ['status' => 'suspended', 'suspended_at' => now()],
            'remove' => ['status' => 'removed', 'ends_at' => now()],
            default => ['weight' => max((int) $ad->weight, self::PROMOTED_WEIGHT)],
        };
        $note = implode(' | ', [now()->toDateTimeString(), $actor->email ?? $actor->getKey(), $label, $reason !== '' ? $reason : 'לא צוינה סיבה']);
        $ad->update($changes + ['internal_note' => collect([$ad->internal_note, $note])->filter()->implode(PHP_EOL)]);

        $this->staff->log($actor, "marketplace.ad.{$action}", $ad, ['id' => $ad->id, 'reason' => $reason]);

        return $this->presentAd($ad);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string, weight: int, body: string}
     */
    public function improveAdText(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $ad = $this->findAd($payload['id'] ?? null);

        $previous = App::getLocale();
        App::setLocale('he');
        try {
            $ad->update(['body' => $this->copy->improve($ad)]);
        } finally {
            App::setLocale($previous);
        }
        $this->staff->log($actor, 'marketplace.ad.text_improved', $ad, ['id' => $ad->id]);

        return $this->presentAd($ad);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{file_id: string, filename: string}
     */
    public function authorizeExportDownload(array $payload): array
    {
        $actor = $this->staff->requireStaff(CurrentStaffActor::require());
        $export = FulfillmentExport::query()->find((int) ($payload['id'] ?? 0)) ?? throw new NotFound;

        $export->update(['download_audit' => [...(array) $export->download_audit, ['user_id' => (string) $actor->getKey(), 'at' => now()->toIso8601String()]]]);
        $this->staff->log($actor, 'marketplace.export.downloaded', $export, ['id' => $export->id]);

        return ['file_id' => (string) $export->path, 'filename' => (string) $export->filename];
    }

    private function findAd(mixed $id): PublishedAd
    {
        return PublishedAd::query()->find((string) $id) ?? throw new NotFound;
    }

    /**
     * @return array{id: string, status: string, weight: int, body: string}
     */
    private function presentAd(PublishedAd $ad): array
    {
        return ['id' => (string) $ad->id, 'status' => (string) $ad->status, 'weight' => (int) $ad->weight, 'body' => (string) $ad->body];
    }
}
