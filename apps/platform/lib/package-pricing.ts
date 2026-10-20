import { t } from "@/lib/i18n/he";
import type {
    MarketingBillingPeriod,
    MarketingPackage,
    MarketingPackagePricing,
    MarketingPromo,
} from "@/types/marketing";

export function displayPrice(pricing: MarketingPackagePricing): {
    final: number | null;
    original: number | null;
} {
    return {
        final: pricing.final_price_ils ?? pricing.price_ils,
        original: pricing.original_price_ils ?? null,
    };
}

function isPricingSet(pricing: MarketingPackagePricing): boolean {
    return (
        displayPrice(pricing).final != null ||
        pricing.period_label !== "" ||
        pricing.price_note !== ""
    );
}

/**
 * A free package (no monthly price) never follows the toggle; a package with
 * nothing set for the chosen period shows its monthly values instead.
 */
export function pricingForPeriod(
    pkg: MarketingPackage,
    period: MarketingBillingPeriod,
): MarketingPackagePricing {
    if (displayPrice(pkg.pricing.monthly).final == null) {
        return pkg.pricing.monthly;
    }

    const chosen = pkg.pricing[period];

    return isPricingSet(chosen) ? chosen : pkg.pricing.monthly;
}

/** Figma yearly badge: "שווה ערך ל־125 ₪ בחודש!" is the yearly price / 12. */
export function monthlyEquivalent(yearlyFinal: number): number {
    return Math.round(yearlyFinal / 12);
}

/** Yearly paid card swaps the badge for the monthly equivalent. */
export function badgeForPeriod(
    pkg: MarketingPackage,
    pricing: MarketingPackagePricing,
    period: MarketingBillingPeriod,
): string {
    const { final } = displayPrice(pricing);

    if (period === "yearly" && final != null && final > 0) {
        return t("marketing.packages.yearlyEquivalent", {
            amount: monthlyEquivalent(final),
        });
    }

    return pkg.badge_label;
}

export function promoVisibleForPeriod(
    promo: MarketingPromo | undefined,
    period: MarketingBillingPeriod,
): boolean {
    if (!promo?.enabled || !promo.title) {
        return false;
    }

    return promo.period === "both" || promo.period === period;
}
