import { describe, expect, it } from "vitest";
import type { MarketingPackage } from "@/types/marketing";
import { advertiserJsonLd } from "./advertiser-json-ld";

const pricing = { period_label: "", price_note: "" };

function plan(title: string, price: number | null): MarketingPackage {
    return {
        title,
        subtitle: "",
        featured: false,
        badge_label: "",
        features: [],
        cta_label: "",
        pricing: {
            monthly: { ...pricing, price_ils: price },
            yearly: { ...pricing, price_ils: null },
        },
    };
}

describe("advertiserJsonLd", () => {
    it("emits the four entities with plan prices and FAQ answers", () => {
        const graph = advertiserJsonLd({
            siteUrl: "https://sabo.example/",
            path: "/esek",
            title: "מפרסמים",
            description: "",
            plans: [plan("חינם", null), plan("מתקדם", 49)],
            faqs: [{ id: 1, question: "כמה?", answer: "חינם" }],
        });

        expect(graph.map((node) => node["@type"])).toEqual([
            "Organization",
            "Service",
            "BreadcrumbList",
            "FAQPage",
        ]);
        expect(
            (graph[1].offers as Array<{ price: number }>).map((offer) => offer.price),
        ).toEqual([0, 49]);
        expect(graph[1].url).toBe("https://sabo.example/esek");
    });

    it("omits FAQPage when there are no questions", () => {
        const graph = advertiserJsonLd({
            siteUrl: "",
            path: "/esek",
            title: "t",
            description: "",
            plans: [],
            faqs: [],
        });

        expect(graph.some((node) => node["@type"] === "FAQPage")).toBe(false);
    });
});
