<?php

namespace App\Domain\Gdpr\Erasers;

use App\Domain\Gdpr\AccountDataEraser;
use App\Enums\CreditLedgerEntryType;
use App\Models\AdvertiserProfile;
use App\Models\CreditLedgerEntry;
use App\Models\CreditWallet;
use App\Models\User;

class CreditsForfeiter implements AccountDataEraser
{
    public function erase(User $user): void
    {
        $profile = $user->advertiserProfile;

        if (! $profile instanceof AdvertiserProfile) {
            return;
        }

        $wallet = $profile->wallet;

        if (! $wallet instanceof CreditWallet) {
            return;
        }

        // Forfeit whatever the wallet balance actually holds so the ledger delta and
        // balance_after stay consistent, even if some credits sit outside the lot filter.
        $forfeited = max(0, (int) $wallet->balance_credits);

        $wallet->lots()
            ->where('remaining_credits', '>', 0)
            ->update(['remaining_credits' => 0]);

        $wallet->forceFill(['balance_credits' => 0])->save();

        if ($forfeited <= 0) {
            return;
        }

        // ponytail: reuse the existing Expiration ledger type to record forfeiture so the
        // remaining balance is zeroed while preserving historical ledger/lot rows for
        // accounting. Ceiling: forfeiture is not its own ledger type; it reads as an expiry.
        CreditLedgerEntry::query()->create([
            'credit_wallet_id' => $wallet->id,
            'advertiser_profile_id' => $profile->id,
            'type' => CreditLedgerEntryType::Expiration->value,
            'credits_delta' => -$forfeited,
            'balance_after' => 0,
            'description' => 'GDPR account deletion: credits forfeited.',
            'metadata' => ['reason' => 'gdpr_account_deletion'],
        ]);
    }
}
