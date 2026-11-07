import { ServiceCode } from "@sabo/ts-contracts";
import type { Metadata } from "next";
import { z } from "zod";
import { correlationHeaders } from "./correlation";
import { readEnvelope } from "./envelope";

const imageSchema = z
    .object({
        url: z.string(),
        alt: z.string().nullish(),
        width: z.number().nullish(),
        height: z.number().nullish(),
        type: z.string().nullish(),
    })
    .passthrough();

/** Subset of laravel/head Head::toArray() that Next consumes. */
export const headDocumentSchema = z
    .object({
        title: z.string().optional(),
        description: z.string().optional(),
        canonical: z.string().optional(),
        robots: z.string().optional(),
        openGraph: z
            .object({
                type: z.string().optional(),
                site_name: z.string().optional(),
                locale: z.string().optional(),
                title: z.string().optional(),
                description: z.string().optional(),
                url: z.string().optional(),
                images: z.array(imageSchema).optional(),
            })
            .passthrough()
            .optional(),
        twitter: z
            .object({
                card: z.string().optional(),
                site: z.string().optional(),
                title: z.string().optional(),
                description: z.string().optional(),
                image: imageSchema.optional(),
            })
            .passthrough()
            .optional(),
        meta: z
            .array(
                z.object({
                    key: z.string(),
                    content: z.string(),
                }),
            )
            .optional(),
        schemas: z.array(z.record(z.string(), z.unknown())).optional(),
    })
    .passthrough();

export type HeadDocument = z.infer<typeof headDocumentSchema>;

export type SeoPagePayload = {
    key: string;
    title: string;
    description: string;
    head: HeadDocument;
};

function fallbackHead(key: string): SeoPagePayload {
    return {
        key,
        title: key,
        description: key,
        head: {
            title: key,
            description: key,
            robots: "all",
            schemas: [],
        },
    };
}

function robotsDirective(value: string | undefined): Metadata["robots"] {
    if (!value) {
        return undefined;
    }
    const parts = value.split(",").map((part) => part.trim().toLowerCase());
    if (parts.includes("none") || (parts.includes("noindex") && parts.includes("nofollow"))) {
        return { index: false, follow: false };
    }
    return {
        index: !parts.includes("noindex"),
        follow: !parts.includes("nofollow"),
    };
}

function keywordsFrom(head: HeadDocument): string | undefined {
    const row = head.meta?.find((item) => item.key === "keywords");
    return row?.content || undefined;
}

/** Next Metadata from a laravel/head toArray() document. */
export function headToMetadata(head: HeadDocument): Metadata {
    const og = head.openGraph;
    const twitter = head.twitter;
    const ogImages = og?.images
        ?.map((image) => image.url)
        .filter((url): url is string => /^https:\/\//.test(url));
    const twitterImage = twitter?.image?.url && /^https:\/\//.test(twitter.image.url)
        ? [twitter.image.url]
        : undefined;

    return {
        title: head.title,
        description: head.description || undefined,
        keywords: keywordsFrom(head),
        robots: robotsDirective(head.robots),
        alternates: head.canonical ? { canonical: head.canonical } : undefined,
        openGraph: {
            title: og?.title || head.title,
            description: og?.description || head.description || undefined,
            url: og?.url || head.canonical || undefined,
            siteName: og?.site_name || undefined,
            locale: og?.locale || "he_IL",
            type: og?.type === "article" ? "article" : "website",
            images: ogImages,
        },
        twitter: {
            card: twitter?.card === "summary" ? "summary" : "summary_large_image",
            title: twitter?.title || og?.title || head.title,
            description: twitter?.description || og?.description || head.description || undefined,
            images: twitterImage ?? ogImages,
            site: twitter?.site || undefined,
        },
    };
}

/** Loads SEO for a page key from platform-api, including the resolved head document. */
export async function loadHead(key: string): Promise<SeoPagePayload> {
    const base = process.env.PLATFORM_API_URL;
    if (!base) {
        return fallbackHead(key);
    }

    try {
        const response = await fetch(`${base}/api/seo/pages/${key}`, {
            headers: correlationHeaders(),
            next: { tags: ["seo"], revalidate: 600 },
        });
        const body = (await response.json()) as {
            status: boolean;
            service: number;
            data: (Omit<SeoPagePayload, "head"> & { head?: unknown }) | null;
            errors: { code: never; message: string }[];
        };

        const data = readEnvelope(body, ServiceCode.GUEST_SEO_PAGE_SHOW);
        const parsed = headDocumentSchema.safeParse(data.head);
        if (!parsed.success) {
            return {
                key: data.key || key,
                title: data.title || key,
                description: data.description || key,
                head: fallbackHead(key).head,
            };
        }

        return {
            key: data.key || key,
            title: data.title || key,
            description: data.description || "",
            head: parsed.data,
        };
    } catch {
        // ponytail: seo_pages / head may be unavailable until domain migrate; upgrade once seed lands
        return fallbackHead(key);
    }
}
