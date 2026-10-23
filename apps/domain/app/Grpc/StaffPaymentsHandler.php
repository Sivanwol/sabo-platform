<?php

namespace App\Grpc;

use App\Domain\Credits\CreditWalletService;
use App\Enums\CreditLedgerEntryType;
use App\Models\CreditCoupon;
use App\Models\CreditCouponRecipient;
use App\Models\CreditWallet;
use App\Models\PaymentIntent;
use App\Staff\Resources\CreditLedgerEntriesResource;
use App\Staff\Resources\CreditWalletsResource;
use App\Support\CurrentStaffActor;
use App\Support\StaffAuthorizer;
use RuntimeException;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Staff payment actions that are not row CRUD: wallet adjustments, coupon CSV import, payment links.
 */
final class StaffPaymentsHandler
{
    private const MAX_CSV_BYTES = 1_000_000;

    private const MAX_CSV_ROWS = 5000;

    public function __construct(
        private readonly StaffAuthorizer $staff = new StaffAuthorizer,
        private readonly CreditWalletService $wallets = new CreditWalletService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{wallet: array<string, mixed>, entry: array<string, mixed>}
     */
    public function adjustCredits(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $wallet = CreditWallet::query()->with('advertiserProfile.user:id,email')->find((string) ($payload['wallet_id'] ?? '')) ?? throw new NotFound;
        $type = CreditLedgerEntryType::tryFrom((string) ($payload['type'] ?? ''));
        $description = trim((string) ($payload['description'] ?? ''));
        if ($type === null || $description === '') {
            throw new ValidationFailed('הנתונים אינם תקינים (type, description)');
        }

        if ($wallet->advertiserProfile === null) {
            throw new NotFound;
        }

        try {
            $entry = $this->wallets->adminAdjust($wallet->advertiserProfile, $type, (int) ($payload['credits_delta'] ?? 0), $description, ['actor_id' => (string) $actor->getKey()]);
        } catch (RuntimeException $e) {
            throw new ValidationFailed(match ($e->getMessage()) {
                'Insufficient advertiser credits.' => 'אין מספיק קרדיטים בארנק',
                'Admin credit adjustment cannot be zero.' => 'הנתונים אינם תקינים (credits_delta)',
                'Unsupported admin credit entry type.' => 'הנתונים אינם תקינים (type)',
                default => 'הנתונים אינם תקינים (credits_delta)',
            });
        }
        $this->staff->log($actor, 'staff.credits.adjusted', $wallet, ['entry_id' => $entry->id, 'type' => $type->value, 'credits_delta' => $entry->credits_delta]);

        return [
            'wallet' => (new CreditWalletsResource)->present($wallet->refresh()),
            'entry' => (new CreditLedgerEntriesResource)->present($entry),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{created: int, updated: int, failed: int}
     */
    public function importCouponRecipients(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $coupon = CreditCoupon::query()->find((string) ($payload['coupon_id'] ?? '')) ?? throw new NotFound;
        $csv = (string) ($payload['csv'] ?? '');
        if (strlen($csv) > self::MAX_CSV_BYTES) {
            throw new ValidationFailed('קובץ ה-CSV גדול מדי');
        }

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, preg_replace('/^\xEF\xBB\xBF/', '', $csv));
        rewind($handle);

        $result = ['created' => 0, 'updated' => 0, 'failed' => 0];
        $line = 0;
        while (($row = fgetcsv($handle, escape: '')) !== false) {
            $line++;
            if ($line > self::MAX_CSV_ROWS + 1) {
                throw new ValidationFailed('יותר מדי שורות ב-CSV');
            }
            if ($row === [null] || ($line === 1 && strtolower(trim((string) $row[0])) === 'email')) {
                continue;
            }

            $email = trim((string) ($row[0] ?? ''));
            $phone = trim((string) ($row[1] ?? ''));
            $credits = trim((string) ($row[2] ?? ''));
            $normalized = ['normalized_email' => CreditCouponRecipient::normalizeEmail($email), 'normalized_phone' => CreditCouponRecipient::normalizePhone($phone)];
            if (($normalized['normalized_email'] === null && $normalized['normalized_phone'] === null)
                || ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false)
                || ($credits !== '' && (! ctype_digit($credits) || (int) $credits < 1 || (int) $credits > 10000))) {
                $result['failed']++;

                continue;
            }

            $recipient = CreditCouponRecipient::query()->updateOrCreate(
                ['credit_coupon_id' => $coupon->id, ...$normalized],
                ['email' => $email ?: null, 'phone' => $phone ?: null, 'credits' => $credits === '' ? null : (int) $credits, 'metadata' => ['imported_from' => 'backoffice_csv', 'row_number' => $line]],
            );
            $result[$recipient->wasRecentlyCreated ? 'created' : 'updated']++;
        }
        fclose($handle);

        $this->staff->log($actor, 'staff.coupon_recipients.imported', $coupon, $result);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{url: string}
     */
    public function openPaymentLink(array $payload): array
    {
        $actor = $this->staff->requireStaff(CurrentStaffActor::require());
        $intent = PaymentIntent::query()->find((string) ($payload['payment_intent_id'] ?? '')) ?? throw new NotFound;
        if (blank($intent->payment_url)) {
            throw new ValidationFailed('אין קישור תשלום לכוונת התשלום הזו');
        }
        $this->staff->log($actor, 'staff.payment_link.opened', $intent, ['id' => (string) $intent->getKey()]);

        return ['url' => (string) $intent->payment_url];
    }
}
