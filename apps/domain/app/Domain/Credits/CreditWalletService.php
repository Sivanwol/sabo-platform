<?php

namespace App\Domain\Credits;

use App\Enums\CreditLedgerEntryType;
use App\Models\AdvertiserProfile;
use App\Models\CreditCoupon;
use App\Models\CreditCouponRecipient;
use App\Models\CreditCouponRedemption;
use App\Models\CreditLedgerEntry;
use App\Models\CreditLot;
use App\Models\CreditWallet;
use App\Models\PublishedAd;
use App\Support\OperationalLog;
use App\Support\PostHogAnalytics;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CreditWalletService
{
    public function walletFor(AdvertiserProfile $advertiserProfile): CreditWallet
    {
        return CreditWallet::query()->firstOrCreate([
            'advertiser_profile_id' => $advertiserProfile->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function grant(
        AdvertiserProfile $advertiserProfile,
        CreditLedgerEntryType $type,
        int $credits,
        array $metadata = [],
    ): CreditLedgerEntry {
        if ($credits <= 0) {
            throw new RuntimeException('Credits grant must be positive.');
        }

        $entry = DB::transaction(function () use ($advertiserProfile, $credits, $metadata, $type): CreditLedgerEntry {
            $wallet = $this->lockedWallet($advertiserProfile);
            $expiresAt = now()->addYear();

            CreditLot::query()->create([
                'credit_wallet_id' => $wallet->id,
                'source_type' => $type->value,
                'original_credits' => $credits,
                'remaining_credits' => $credits,
                'granted_at' => now(),
                'expires_at' => $expiresAt,
                'metadata' => $metadata,
            ]);

            $balance = $this->refreshBalance($wallet);

            return $this->ledger($wallet, $advertiserProfile, $type, $credits, $balance, [
                'expires_at' => $expiresAt,
                'metadata' => $metadata,
            ]);
        });

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $pricingSnapshot
     */
    public function debitForAd(
        AdvertiserProfile $advertiserProfile,
        PublishedAd $publishedAd,
        int $credits,
        array $pricingSnapshot,
    ): CreditLedgerEntry {
        if ($credits <= 0) {
            throw new RuntimeException('Ad charge must be positive.');
        }

        return DB::transaction(function () use ($advertiserProfile, $credits, $pricingSnapshot, $publishedAd): CreditLedgerEntry {
            $wallet = $this->lockedWallet($advertiserProfile);
            $remaining = $credits;
            $consumedLots = [];

            /** @var iterable<CreditLot> $lots */
            $lots = $wallet->lots()
                ->where('remaining_credits', '>', 0)
                ->where('expires_at', '>', now())
                ->orderBy('expires_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($lots as $lot) {
                if ($remaining === 0) {
                    break;
                }

                $consume = min($remaining, $lot->remaining_credits);
                $lot->forceFill(['remaining_credits' => $lot->remaining_credits - $consume])->save();
                $remaining -= $consume;
                $consumedLots[] = [
                    'lot_id' => $lot->id,
                    'credits' => $consume,
                    'expires_at' => $lot->expires_at?->toDateString(),
                ];
            }

            if ($remaining > 0) {
                throw new RuntimeException('Insufficient advertiser credits.');
            }

            $balance = $this->refreshBalance($wallet);

            return $this->ledger($wallet, $advertiserProfile, CreditLedgerEntryType::AdCharge, -$credits, $balance, [
                'published_ad_id' => $publishedAd->id,
                'metadata' => [
                    'pricing_snapshot' => $pricingSnapshot,
                    'consumed_lots' => $consumedLots,
                ],
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function debitForAdFeature(
        AdvertiserProfile $advertiserProfile,
        PublishedAd $publishedAd,
        CreditLedgerEntryType $type,
        int $credits,
        array $metadata = [],
    ): CreditLedgerEntry {
        if ($credits <= 0) {
            throw new RuntimeException('Ad feature charge must be positive.');
        }

        if (! in_array($type, [CreditLedgerEntryType::ApplicantPoolPurchase, CreditLedgerEntryType::ApplicantWindowExtension], true)) {
            throw new RuntimeException('Unsupported ad feature entry type.');
        }

        return DB::transaction(function () use ($advertiserProfile, $publishedAd, $type, $credits, $metadata): CreditLedgerEntry {
            $wallet = $this->lockedWallet($advertiserProfile);
            $remaining = $credits;
            $consumedLots = [];

            /** @var iterable<CreditLot> $lots */
            $lots = $wallet->lots()
                ->where('remaining_credits', '>', 0)
                ->where('expires_at', '>', now())
                ->orderBy('expires_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($lots as $lot) {
                if ($remaining === 0) {
                    break;
                }

                $consume = min($remaining, $lot->remaining_credits);
                $lot->forceFill(['remaining_credits' => $lot->remaining_credits - $consume])->save();
                $remaining -= $consume;
                $consumedLots[] = [
                    'lot_id' => $lot->id,
                    'credits' => $consume,
                    'expires_at' => $lot->expires_at?->toDateString(),
                ];
            }

            if ($remaining > 0) {
                throw new RuntimeException('Insufficient advertiser credits.');
            }

            $balance = $this->refreshBalance($wallet);

            return $this->ledger($wallet, $advertiserProfile, $type, -$credits, $balance, [
                'published_ad_id' => $publishedAd->id,
                'metadata' => [
                    ...$metadata,
                    'consumed_lots' => $consumedLots,
                ],
            ]);
        });
    }

    public function expireLots(): int
    {
        $expiredCredits = 0;

        CreditLot::query()
            ->where('remaining_credits', '>', 0)
            ->where('expires_at', '<=', now())
            ->with('wallet.advertiserProfile')
            ->orderBy('id')
            ->chunkById(100, function ($lots) use (&$expiredCredits): void {
                foreach ($lots as $lot) {
                    DB::transaction(function () use (&$expiredCredits, $lot): void {
                        /** @var CreditLot $lot */
                        $lot->refresh();

                        if ($lot->remaining_credits <= 0 || $lot->expires_at?->isFuture()) {
                            return;
                        }

                        $wallet = $lot->wallet()->lockForUpdate()->firstOrFail();
                        $advertiserProfile = $wallet->advertiserProfile;
                        $credits = $lot->remaining_credits;

                        $lot->forceFill(['remaining_credits' => 0])->save();
                        $balance = $this->refreshBalance($wallet);
                        $expiredCredits += $credits;

                        $this->ledger($wallet, $advertiserProfile, CreditLedgerEntryType::Expiration, -$credits, $balance, [
                            'expires_at' => $lot->expires_at,
                            'metadata' => ['lot_id' => $lot->id],
                        ]);
                    });
                }
            });

        return $expiredCredits;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function recordNoRefundRemoval(AdvertiserProfile $advertiserProfile, PublishedAd $publishedAd, array $metadata = []): CreditLedgerEntry
    {
        return DB::transaction(function () use ($advertiserProfile, $metadata, $publishedAd): CreditLedgerEntry {
            $wallet = $this->walletFor($advertiserProfile);
            $balance = $wallet->balance_credits;

            return $this->ledger($wallet, $advertiserProfile, CreditLedgerEntryType::AdRemovalNoRefund, 0, $balance, [
                'published_ad_id' => $publishedAd->id,
                'metadata' => $metadata,
                'description' => __('platform.credits.no_refund_removal'),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function adminAdjust(
        AdvertiserProfile $advertiserProfile,
        CreditLedgerEntryType $type,
        int $creditsDelta,
        ?string $description = null,
        array $metadata = [],
    ): CreditLedgerEntry {
        if (! in_array($type, [CreditLedgerEntryType::AdminAdjustment, CreditLedgerEntryType::AdminRefund], true)) {
            throw new RuntimeException('Unsupported admin credit entry type.');
        }

        if ($creditsDelta === 0) {
            throw new RuntimeException('Admin credit adjustment cannot be zero.');
        }

        return DB::transaction(function () use ($advertiserProfile, $creditsDelta, $description, $metadata, $type): CreditLedgerEntry {
            $wallet = $this->lockedWallet($advertiserProfile);
            $entryMetadata = $metadata;

            if ($creditsDelta > 0) {
                $expiresAt = now()->addYear();

                CreditLot::query()->create([
                    'credit_wallet_id' => $wallet->id,
                    'source_type' => $type->value,
                    'original_credits' => $creditsDelta,
                    'remaining_credits' => $creditsDelta,
                    'granted_at' => now(),
                    'expires_at' => $expiresAt,
                    'metadata' => $metadata,
                ]);

                $entryMetadata['expires_at'] = $expiresAt->toDateString();
            } else {
                $remaining = abs($creditsDelta);
                $consumedLots = [];

                /** @var iterable<CreditLot> $lots */
                $lots = $wallet->lots()
                    ->where('remaining_credits', '>', 0)
                    ->where('expires_at', '>', now())
                    ->orderBy('expires_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($lots as $lot) {
                    if ($remaining === 0) {
                        break;
                    }

                    $consume = min($remaining, $lot->remaining_credits);
                    $lot->forceFill(['remaining_credits' => $lot->remaining_credits - $consume])->save();
                    $remaining -= $consume;
                    $consumedLots[] = [
                        'lot_id' => $lot->id,
                        'credits' => $consume,
                        'expires_at' => $lot->expires_at?->toDateString(),
                    ];
                }

                if ($remaining > 0) {
                    throw new RuntimeException('Insufficient advertiser credits.');
                }

                $entryMetadata['consumed_lots'] = $consumedLots;
            }

            $balance = $this->refreshBalance($wallet);

            return $this->ledger($wallet, $advertiserProfile, $type, $creditsDelta, $balance, [
                'description' => $description,
                'metadata' => $entryMetadata,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function redeemCoupon(AdvertiserProfile $advertiserProfile, string $code, array $metadata = []): CreditLedgerEntry
    {
        $normalizedCode = CreditCoupon::normalizeCode($code);

        $entry = DB::transaction(function () use ($advertiserProfile, $metadata, $normalizedCode): CreditLedgerEntry {
            $coupon = CreditCoupon::query()
                ->where('code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            if (! $coupon instanceof CreditCoupon || ! $coupon->isRedeemableNow()) {
                throw new RuntimeException('Credit coupon is not available.');
            }

            $alreadyRedeemed = CreditCouponRedemption::query()
                ->where('credit_coupon_id', $coupon->id)
                ->where('advertiser_profile_id', $advertiserProfile->id)
                ->count();

            if ($alreadyRedeemed >= $coupon->max_redemptions_per_advertiser) {
                throw new RuntimeException('Credit coupon has already been redeemed by this advertiser.');
            }

            $recipient = $this->eligibleCouponRecipient($coupon, $advertiserProfile);
            $credits = (int) ($recipient?->credits ?? $coupon->credits);

            if ($credits <= 0) {
                throw new RuntimeException('Credit coupon does not grant credits.');
            }

            $wallet = $this->lockedWallet($advertiserProfile);
            $expiresAt = now()->addYear();

            $lot = CreditLot::query()->create([
                'credit_wallet_id' => $wallet->id,
                'source_type' => CreditLedgerEntryType::CouponRedemption->value,
                'original_credits' => $credits,
                'remaining_credits' => $credits,
                'granted_at' => now(),
                'expires_at' => $expiresAt,
                'metadata' => [
                    ...$metadata,
                    'coupon_id' => $coupon->id,
                    'coupon_code' => $coupon->code,
                    'coupon_recipient_id' => $recipient?->id,
                ],
            ]);

            $balance = $this->refreshBalance($wallet);
            $entry = $this->ledger($wallet, $advertiserProfile, CreditLedgerEntryType::CouponRedemption, $credits, $balance, [
                'description' => __('platform.credits.coupon_redeemed', ['code' => $coupon->code]),
                'expires_at' => $expiresAt,
                'metadata' => [
                    ...$metadata,
                    'coupon_id' => $coupon->id,
                    'coupon_code' => $coupon->code,
                    'coupon_recipient_id' => $recipient?->id,
                    'lot_id' => $lot->id,
                ],
            ]);

            $redemption = CreditCouponRedemption::query()->create([
                'credit_coupon_id' => $coupon->id,
                'advertiser_profile_id' => $advertiserProfile->id,
                'credit_wallet_id' => $wallet->id,
                'credit_lot_id' => $lot->id,
                'credit_ledger_entry_id' => $entry->id,
                'credits' => $credits,
                'redeemed_at' => now(),
                'metadata' => [
                    ...$metadata,
                    'coupon_recipient_id' => $recipient?->id,
                ],
            ]);

            $recipient?->forceFill([
                'user_id' => $advertiserProfile->user_id,
                'credit_coupon_redemption_id' => $redemption->id,
                'redeemed_at' => now(),
            ])->save();

            if ($coupon->max_redemptions !== null && $coupon->redemptions()->count() >= $coupon->max_redemptions) {
                $coupon->forceFill([
                    'is_active' => false,
                    'metadata' => [
                        ...($coupon->metadata ?? []),
                        'auto_deactivated_at' => now()->toIso8601String(),
                        'auto_deactivated_reason' => 'max_redemptions_reached',
                    ],
                ])->save();
            }

            return $entry;
        });

        return $entry;
    }

    private function eligibleCouponRecipient(CreditCoupon $coupon, AdvertiserProfile $advertiserProfile): ?CreditCouponRecipient
    {
        if (! $coupon->recipients()->exists()) {
            return null;
        }

        $user = $advertiserProfile->user;
        $email = CreditCouponRecipient::normalizeEmail($user?->email);
        $phone = CreditCouponRecipient::normalizePhone($user?->phone);

        $recipient = $coupon->recipients()
            ->whereNull('redeemed_at')
            ->where(function ($query) use ($email, $phone): void {
                if ($email !== null) {
                    $query->orWhere('normalized_email', $email);
                }

                if ($phone !== null) {
                    $query->orWhere('normalized_phone', $phone);
                }
            })
            ->lockForUpdate()
            ->first();

        if (! $recipient instanceof CreditCouponRecipient) {
            throw new RuntimeException('Credit coupon is not available for this advertiser.');
        }

        if ($recipient->user_id !== null && $recipient->user_id !== $advertiserProfile->user_id) {
            throw new RuntimeException('Credit coupon recipient does not match this advertiser.');
        }

        return $recipient;
    }

    private function refreshBalance(CreditWallet $wallet): int
    {
        $balance = (int) $wallet->lots()
            ->where('remaining_credits', '>', 0)
            ->where('expires_at', '>', now())
            ->sum('remaining_credits');

        $wallet->forceFill(['balance_credits' => $balance])->save();

        return $balance;
    }

    private function lockedWallet(AdvertiserProfile $advertiserProfile): CreditWallet
    {
        $wallet = $this->walletFor($advertiserProfile);

        return CreditWallet::query()
            ->whereKey($wallet->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * @param  array{published_ad_id?: string, description?: string, expires_at?: mixed, metadata?: array<string, mixed>}  $options
     */
    private function ledger(
        CreditWallet $wallet,
        AdvertiserProfile $advertiserProfile,
        CreditLedgerEntryType $type,
        int $delta,
        int $balance,
        array $options = [],
    ): CreditLedgerEntry {
        $entry = CreditLedgerEntry::query()->create([
            'credit_wallet_id' => $wallet->id,
            'advertiser_profile_id' => $advertiserProfile->id,
            'published_ad_id' => $options['published_ad_id'] ?? null,
            'type' => $type->value,
            'credits_delta' => $delta,
            'balance_after' => $balance,
            'description' => $options['description'] ?? null,
            'expires_at' => $options['expires_at'] ?? null,
            'metadata' => $options['metadata'] ?? [],
        ]);

        app(PostHogAnalytics::class)->capture('credit_wallet_changed', [
            'credit_wallet_id' => $wallet->id,
            'advertiser_profile_id' => $advertiserProfile->id,
            'published_ad_id' => $entry->published_ad_id,
            'type' => $type->value,
            'credits_delta' => $delta,
            'balance_after' => $balance,
        ], $advertiserProfile->user, important: true);
        OperationalLog::info('credit_wallet_changed', [
            'credit_wallet_id' => $wallet->id,
            'advertiser_profile_id' => $advertiserProfile->id,
            'published_ad_id' => $entry->published_ad_id,
            'type' => $type->value,
            'credits_delta' => $delta,
            'balance_after' => $balance,
        ], $advertiserProfile->user);

        return $entry;
    }
}
