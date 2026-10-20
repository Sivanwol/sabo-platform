<?php

namespace App\Domain\Publishing;

use App\Domain\Credits\CreditWalletService;
use App\Models\AdvertiserProfile;
use App\Models\PublishedAd;
use App\Support\AdMarketplaceSettings;
use Carbon\CarbonInterface;

class AdActivator
{
    /**
     * @param  array<string, mixed>  $quote
     */
    public function activateAndCharge(
        PublishedAd $ad,
        AdvertiserProfile $advertiserProfile,
        array $quote,
        CreditWalletService $wallets,
        AdMarketplaceSettings $settings,
        CarbonInterface $now,
    ): void {
        $lifetimeDays = $settings->lifetimeDays();
        $credits = (int) $quote['total'];
        $endsAt = $now->copy()->addDays($lifetimeDays);

        $ad->forceFill([
            'status' => 'active',
            'charged_credits' => $credits,
            'pricing_snapshot' => $quote,
            'terms_accepted_at' => $now,
            'starts_at' => $now,
            'ends_at' => $endsAt,
            'applications_close_at' => $endsAt->copy()->addDays($settings->applicantWindowDays()),
            'scheduled_publish_at' => null,
            'payment_status' => 'paid',
        ])->save();

        $wallets->debitForAd($advertiserProfile, $ad, $credits, $quote);
    }
}
