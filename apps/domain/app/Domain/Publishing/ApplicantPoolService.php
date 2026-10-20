<?php

namespace App\Domain\Publishing;

use App\Models\PublishedAd;
use App\Support\AdMarketplaceSettings;

/**
 * Tiered applicant visibility: FIFO auto-reveal up to cap + purchased slots while the
 * viewing window is open. ponytail: click-to-reveal can return later; revealed_at unused.
 */
class ApplicantPoolService
{
    private const MAX_POOL_PURCHASES = 2;

    public function maxViewable(PublishedAd $ad, AdMarketplaceSettings $settings): int
    {
        return min(
            $ad->applicant_pool_size + $ad->purchased_applicant_slots,
            $settings->applicantMaxViewable(),
        );
    }

    public function visibleCount(PublishedAd $ad, AdMarketplaceSettings $settings): int
    {
        return min($ad->applicantLeads()->count(), $this->maxViewable($ad, $settings));
    }

    public function windowOpen(PublishedAd $ad): bool
    {
        return $ad->applications_close_at === null || $ad->applications_close_at->isFuture();
    }

    public function contactVisible(PublishedAd $ad, int $index, AdMarketplaceSettings $settings): bool
    {
        return $this->windowOpen($ad) && $index < $this->maxViewable($ad, $settings);
    }

    public function isMasked(PublishedAd $ad, int $index, AdMarketplaceSettings $settings): bool
    {
        return ! $this->contactVisible($ad, $index, $settings);
    }

    public function maskReason(PublishedAd $ad, int $index, AdMarketplaceSettings $settings): ?string
    {
        if (! $this->isMasked($ad, $index, $settings)) {
            return null;
        }

        if (! $this->windowOpen($ad)) {
            return 'window_closed';
        }

        return 'view_cap';
    }

    public function remainingPurchasableSlots(PublishedAd $ad, AdMarketplaceSettings $settings): int
    {
        return max(0, $settings->applicantMaxViewable() - $this->maxViewable($ad, $settings));
    }

    public function canBuyMoreApplicants(PublishedAd $ad, AdMarketplaceSettings $settings): bool
    {
        return $ad->applicant_pool_purchase_count < self::MAX_POOL_PURCHASES
            && $this->remainingPurchasableSlots($ad, $settings) > 0;
    }

    public function canBuyMoreWindowDays(PublishedAd $ad): bool
    {
        if ($ad->applicant_window_extensions > 0) {
            return false;
        }

        if ($ad->applications_close_at === null) {
            return false;
        }

        return now()->addDay()->lte($ad->applications_close_at);
    }

    /**
     * @return array{added: int, credits: int}
     */
    public function buyMoreApplicants(PublishedAd $ad, AdMarketplaceSettings $settings): array
    {
        if ($ad->applicant_pool_purchase_count >= self::MAX_POOL_PURCHASES) {
            throw new \RuntimeException('Applicant pool purchase cap reached.');
        }

        $batch = $settings->buyMoreApplicantCount();
        $credits = $settings->buyMoreApplicantCredits();
        $remaining = $this->remainingPurchasableSlots($ad, $settings);

        if ($remaining === 0) {
            throw new \RuntimeException('Applicant view cap reached.');
        }

        $added = min($batch, $remaining);
        $ad->increment('purchased_applicant_slots', $added);
        $ad->increment('applicant_pool_purchase_count');

        return ['added' => $added, 'credits' => $credits];
    }

    /**
     * @return array{days: int, credits: int}
     */
    public function buyMoreWindowDays(PublishedAd $ad, AdMarketplaceSettings $settings): array
    {
        if ($ad->applicant_window_extensions > 0) {
            throw new \RuntimeException('Applicant window extension already used.');
        }

        if ($ad->applications_close_at === null || now()->addDay()->gt($ad->applications_close_at)) {
            throw new \RuntimeException('Applicant window extension not allowed within 24 hours of close.');
        }

        $days = $settings->buyMoreWindowDaysCount();
        $credits = $settings->buyMoreWindowDaysCredits();
        $base = $this->windowOpen($ad) && $ad->applications_close_at !== null
            ? $ad->applications_close_at
            : now();

        $ad->forceFill([
            'applications_close_at' => $base->copy()->addDays($days),
            'applicant_window_extensions' => 1,
        ])->save();

        return ['days' => $days, 'credits' => $credits];
    }
}
