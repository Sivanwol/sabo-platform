import { describe, expect, it } from "vitest";
import {
    badgeForPeriod,
    displayPrice,
    monthlyEquivalent,
    pricingForPeriod,
    promoVisibleForPeriod,
} from "./package-pricing";
import type { MarketingPackage } from "@/types/marketing";

// Figma 220:3 (monthly) and 586:2136 (yearly).
const free = {
    price_ils: null,
    period_label: "חינם",
    price_note: "ללא דמי מנוי",
};
const pro = {
    title: "שליח מקצועי",
    badge_label: "הכי מקיף",
    pricing: {
        monthly: {
            price_ils: 250,
            period_label: "בחודש",
            price_note: "",
            discount_percent: 40,
            final_price_ils: 150,
            original_price_ils: 250,
        },
        yearly: {
            price_ils: 1500,
            period_label: "בשנה",
            price_note: "",
            final_price_ils: 1500,
        },
    },
} as unknown as MarketingPackage;
const starter = {
    title: "שליח מתחיל",
    badge_label: "",
    pricing: { monthly: free, yearly: free },
} as unknown as MarketingPackage;

describe("pricingForPeriod", () => {
    it("never changes the free plan with the toggle", () => {
        expect(pricingForPeriod(starter, "yearly")).toBe(free);
        expect(pricingForPeriod(starter, "monthly")).toBe(free);
    });

    it("switches the paid plan between monthly and yearly", () => {
        expect(displayPrice(pricingForPeriod(pro, "monthly"))).toEqual({
            final: 150,
            original: 250,
        });
        expect(displayPrice(pricingForPeriod(pro, "yearly"))).toEqual({
            final: 1500,
            original: null,
        });
    });
});

describe("badgeForPeriod", () => {
    it("shows the Figma monthly equivalent on yearly only", () => {
        expect(monthlyEquivalent(1500)).toBe(125);
        expect(badgeForPeriod(pro, pro.pricing.yearly, "yearly")).toBe(
            "שווה ערך ל־125 ₪ בחודש!",
        );
        expect(badgeForPeriod(pro, pro.pricing.monthly, "monthly")).toBe(
            "הכי מקיף",
        );
    });
});

describe("displayPrice", () => {
    it("prefers final_price_ils and keeps struck original", () => {
        expect(
            displayPrice({
                price_ils: 250,
                period_label: "בחודש",
                price_note: "",
                final_price_ils: 150,
                original_price_ils: 250,
                discount_percent: 40,
            }),
        ).toEqual({ final: 150, original: 250 });
    });

    it("falls back to price_ils when final is missing", () => {
        expect(
            displayPrice({
                price_ils: 150,
                period_label: "בחודש",
                price_note: "",
            }),
        ).toEqual({ final: 150, original: null });
    });
});

describe("promoVisibleForPeriod", () => {
    it("shows a both-period promo on monthly and yearly", () => {
        const promo = {
            enabled: true,
            title: "מבצע",
            subtitle: "",
            period: "both" as const,
        };

        expect(promoVisibleForPeriod(promo, "yearly")).toBe(true);
        expect(promoVisibleForPeriod(promo, "monthly")).toBe(true);
    });

    it("shows yearly promo only on yearly", () => {
        const promo = {
            enabled: true,
            title: "מבצע",
            subtitle: "",
            period: "yearly" as const,
        };

        expect(promoVisibleForPeriod(promo, "yearly")).toBe(true);
        expect(promoVisibleForPeriod(promo, "monthly")).toBe(false);
    });
});
