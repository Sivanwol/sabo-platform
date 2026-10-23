<?php

namespace App\Grpc;

/**
 * Payment actions staff run from the back office. Rules and audit rows live on the domain.
 */
final class PaymentsWriteGateway
{
    public function __construct(private readonly DomainGateway $domain) {}

    /**
     * Add or remove credits on one wallet. The domain checks the role and the balance.
     *
     * @return array<string, mixed>
     */
    public function adjustCredits(string $walletId, string $type, int $creditsDelta, string $description): array
    {
        return $this->domain->staffPayments('AdjustCredits', [
            'wallet_id' => $walletId,
            'type' => $type,
            'credits_delta' => $creditsDelta,
            'description' => $description,
        ]);
    }

    /**
     * @return array{created: int, updated: int, failed: int}
     */
    public function importCouponRecipients(string $couponId, string $csv): array
    {
        $result = $this->domain->staffPayments('ImportCouponRecipients', ['coupon_id' => $couponId, 'csv' => $csv]);

        return [
            'created' => (int) ($result['created'] ?? 0),
            'updated' => (int) ($result['updated'] ?? 0),
            'failed' => (int) ($result['failed'] ?? 0),
        ];
    }

    public function paymentLink(string $paymentIntentId): string
    {
        return (string) ($this->domain->staffPayments('OpenPaymentLink', ['payment_intent_id' => $paymentIntentId])['url'] ?? '');
    }
}
