import type { Metadata } from "next";

/** CMS-driven metadata fields shared by every public page. */
export type SeoFields = {
    title: string;
    description: string;
    keywords?: string;
    canonical?: string;
    robots?: string;
    og_title?: string;
    og_description?: string;
    og_image?: string;
    twitter_card?: string;
};

function ogImages(url: string | null | undefined): string[] | undefined {
    return url && /^https:\/\//.test(url) ? [url] : undefined;
}

function robotsDirective(value: string | undefined): Metadata["robots"] {
    if (!value) {
        return undefined;
    }
    const parts = value.split(",").map((part) => part.trim().toLowerCase());
    return {
        index: !parts.includes("noindex"),
        follow: !parts.includes("nofollow"),
    };
}

/** Builds the Next.js metadata object from a page key. */
export function metadataFor(seo: SeoFields): Metadata {
    const title = seo.title;
    const description = seo.description || undefined;
    const ogTitle = seo.og_title || title;
    const ogDescription = seo.og_description || description;

    return {
        title,
        description,
        keywords: seo.keywords || undefined,
        robots: robotsDirective(seo.robots),
        alternates: seo.canonical
            ? { canonical: seo.canonical }
            : undefined,
        openGraph: {
            title: ogTitle,
            description: ogDescription,
            images: ogImages(seo.og_image),
            locale: "he_IL",
            url: seo.canonical || undefined,
        },
        twitter: {
            card:
                seo.twitter_card === "summary"
                    ? "summary"
                    : "summary_large_image",
            title: ogTitle,
            description: ogDescription,
            images: ogImages(seo.og_image),
        },
    };
}
