import type { Metadata } from "next";
import { headDocumentSchema, headToMetadata } from "@/lib/head";
import type { ContentPage } from "./types";

/** Next metadata for a content page. Prefers the resolved laravel/head document when present. */
export function contentMetadata(page: ContentPage, options: { preview?: boolean } = {}): Metadata {
    const parsed = headDocumentSchema.safeParse(page.head);
    if (parsed.success) {
        const metadata = headToMetadata(parsed.data);
        if (options.preview) {
            return { ...metadata, robots: { index: false, follow: false } };
        }

        return {
            ...metadata,
            alternates: {
                ...(typeof metadata.alternates === "object" ? metadata.alternates : {}),
                types: { "text/markdown": `/${page.slug}.md` },
            },
        };
    }

    // Fallback when platform-api has not attached head yet.
    const { seo } = page;
    const title = seo.title || page.title;
    const noindex =
        options.preview === true || seo.noindex || (seo.robots ?? "").includes("noindex");
    const image = seo.og_image || seo.og_image_path;

    return {
        title,
        description: seo.description || undefined,
        keywords: seo.keywords || undefined,
        robots: noindex ? { index: false, follow: false } : undefined,
        alternates: options.preview
            ? undefined
            : {
                  canonical: seo.canonical || seo.canonical_url || undefined,
                  types: { "text/markdown": `/${page.slug}.md` },
              },
        openGraph: {
            title: seo.og_title || title,
            description: seo.og_description || seo.description || undefined,
            images: image && /^https:\/\//.test(image) ? [image] : undefined,
        },
        twitter: {
            card: seo.twitter_card === "summary" ? "summary" : "summary_large_image",
        },
    };
}
