<?php

namespace App\Enums;

enum CreditLedgerEntryType: string
{
    case InitialGrant = 'initial_grant';
    case MonthlyGrant = 'monthly_grant';
    case Purchase = 'purchase';
    case CouponRedemption = 'coupon_redemption';
    case AdCharge = 'ad_charge';
    case Expiration = 'expiration';
    case AdminAdjustment = 'admin_adjustment';
    case AdminRefund = 'admin_refund';
    case AdRemovalNoRefund = 'ad_removal_no_refund';
    case ApplicantPoolPurchase = 'applicant_pool_purchase';
    case ApplicantWindowExtension = 'applicant_window_extension';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }
}
