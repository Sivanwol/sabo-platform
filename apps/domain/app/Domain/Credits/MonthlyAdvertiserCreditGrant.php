<?php

namespace App\Domain\Credits;

use App\Enums\CreditLedgerEntryType;
use App\Models\AdvertiserProfile;
use App\Models\MonthlyCreditOverride;
use App\Support\OperationalLog;
use App\Support\ScheduleFrequency;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class MonthlyAdvertiserCreditGrant
{
    public function __construct(
        private readonly CreditWalletService $wallets,
        private readonly FreeCreditGrantSettings $settings,
    ) {}

    public function grantDueCredits(): int
    {
        try {
            if (! $this->settings->enabled()) {
                $this->settings->recordRun(0, 0);

                return 0;
            }

            $frequency = $this->settings->frequency();
            $grantKey = ScheduleFrequency::periodKey($frequency);
            $granted = 0;
            $skipped = 0;

            $this->eligibleAdvertisersQuery()
                ->with(['user.monthlyCreditOverride', 'wallet.ledgerEntries'])
                ->orderBy('id')
                ->chunkById(100, function ($profiles) use ($frequency, $grantKey, &$granted, &$skipped): void {
                    foreach ($profiles as $profile) {
                        /** @var AdvertiserProfile $profile */
                        $effective = $this->effectiveMonthlyCredits($profile);

                        if ($effective['credits'] <= 0) {
                            $skipped++;

                            continue;
                        }

                        $alreadyGranted = $profile->wallet?->ledgerEntries()
                            ->where('type', CreditLedgerEntryType::MonthlyGrant->value)
                            ->where('metadata->grant_period', $grantKey)
                            ->exists() ?? false;

                        if ($alreadyGranted) {
                            $skipped++;

                            continue;
                        }

                        $this->wallets->grant($profile, CreditLedgerEntryType::MonthlyGrant, $effective['credits'], [
                            'grant_period' => $grantKey,
                            'grant_frequency' => $frequency,
                            'grant_source' => $effective['source'],
                            'override_id' => $effective['override_id'],
                        ]);
                        $granted++;
                    }
                });

            $this->settings->recordRun($granted, $skipped);
            OperationalLog::info('monthly_advertiser_credit_grant_completed', [
                'granted' => $granted,
                'skipped' => $skipped,
                'frequency' => $frequency,
                'grant_period' => $grantKey,
            ]);

            return $granted;
        } catch (Throwable $exception) {
            $this->settings->recordFailure($exception);
            OperationalLog::warning('monthly_advertiser_credit_grant_failed', [
                'exception_class' => $exception::class,
                'exception_message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    public function monthlyCredits(): int
    {
        return $this->settings->credits();
    }

    public function eligibleAdvertisersQuery(): Builder
    {
        return AdvertiserProfile::query()
            ->whereHas('user', function (Builder $query): void {
                $query
                    ->where('status', 'active')
                    ->whereNotNull('onboarding_completed_at')
                    ->where('account_type', 'advertiser')
                    ->whereNull('suspended_at')
                    ->whereNull('banned_at')
                    ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'advertiser_user'))
                    ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->whereIn('name', ['super_admin', 'admin', 'operator', 'delivery_user', 'courier']));
            })
            ->when($this->settings->excludePaymentProblems(), function (Builder $query): void {
                $query
                    ->whereDoesntHave('paymentIntents', fn (Builder $query): Builder => $query->where('status', 'failed'))
                    ->whereDoesntHave('publishedAds', fn (Builder $query): Builder => $query->where('payment_status', 'failed'));
            });
    }

    /**
     * @return array{credits: int, source: string, override_id: int|null}
     */
    private function effectiveMonthlyCredits(AdvertiserProfile $profile): array
    {
        $override = $profile->user?->monthlyCreditOverride;

        if ($override instanceof MonthlyCreditOverride && $override->isActiveNow()) {
            if ($override->is_excluded) {
                return [
                    'credits' => 0,
                    'source' => 'user_excluded',
                    'override_id' => $override->id,
                ];
            }

            if ($override->credits !== null) {
                return [
                    'credits' => max(0, (int) $override->credits),
                    'source' => 'user_override',
                    'override_id' => $override->id,
                ];
            }
        }

        return [
            'credits' => $this->monthlyCredits(),
            'source' => 'default_policy',
            'override_id' => null,
        ];
    }
}
