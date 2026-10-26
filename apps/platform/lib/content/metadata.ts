import type { Metadata } from "next";
import type { ContentPage } from "./types";

/** The domain stores a file path; only an absolute URL can be used as an OG image as is. */
function ogImage(path: string | null | undefined): string[] | undefined {
    return path && /^https:\/\//.test(path) ? [path] : undefined;
}

/** Next metadata for a content page, built from its SEO block. Previews never get indexed. */
export function contentMetadata(page: ContentPage, options: { preview?: boolean } = {}): Metadata {
    const { seo } = page;
    const title = seo.title || page.title;
    const noindex = options.preview === true || seo.noindex;

    return {
        title,
        description: seo.description || undefined,
        keywords: seo.keywords || undefined,
        robots: noindex ? { index: false, follow: false } : undefined,
        alternates: options.preview
            ? undefined
            : {
                  canonical: seo.canonical_url || undefined,
                  types: { "text/markdown": `/${page.slug}.md` },
              },
        openGraph: {
            title: seo.og_title || title,
            description: seo.og_description || seo.description || undefined,
            images: ogImage(seo.og_image_path),
        },
        twitter: {
            card: seo.twitter_card === "summary" ? "summary" : "summary_large_image",
        },
    };
}
