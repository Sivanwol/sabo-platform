import { displayPrice } from "@/lib/package-pricing";
import type { MarketingFaqItem, MarketingPackage } from "@/types/marketing";

type Node = Record<string, unknown>;

type AdvertiserJsonLdInput = {
    siteUrl: string;
    path: string;
    title: string;
    description: string;
    plans: MarketingPackage[];
    faqs: MarketingFaqItem[];
};

/** schema.org graph for the advertiser landing page: Organization, Service with Offers, FAQPage, BreadcrumbList. */
export function advertiserJsonLd({
    siteUrl,
    path,
    title,
    description,
    plans,
    faqs,
}: AdvertiserJsonLdInput): Node[] {
    const origin = siteUrl.replace(/\/$/, "");
    const url = `${origin}${path}`;
    const graph: Node[] = [
        {
            "@type": "Organization",
            "@id": `${origin}/#organization`,
            name: "Sabo",
            url: origin || "/",
            logo: `${origin}/images/marketing/logo-mark.png`,
        },
        {
            "@type": "Service",
            "@id": `${url}#service`,
            name: title,
            description: description || undefined,
            url,
            inLanguage: "he",
            provider: { "@id": `${origin}/#organization` },
            offers: plans.map((plan) => ({
                "@type": "Offer",
                name: plan.title,
                description: plan.subtitle || undefined,
                price: displayPrice(plan.pricing.monthly).final ?? 0,
                priceCurrency: "ILS",
                url,
            })),
        },
        {
            "@type": "BreadcrumbList",
            itemListElement: [
                { "@type": "ListItem", position: 1, name: "Sabo", item: origin || "/" },
                { "@type": "ListItem", position: 2, name: title, item: url },
            ],
        },
    ];

    if (faqs.length > 0) {
        graph.push({
            "@type": "FAQPage",
            mainEntity: faqs.map((faq) => ({
                "@type": "Question",
                name: faq.question,
                acceptedAnswer: { "@type": "Answer", text: faq.answer },
            })),
        });
    }

    return graph;
}
