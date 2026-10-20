/** CMS-driven metadata fields shared by every public page. */
export type SeoFields = {
    title: string;
    description: string;
    keywords?: string;
};

/** Builds the Next.js metadata object from a page key. */
export function metadataFor(seo: SeoFields) {
    return {
        title: seo.title,
        description: seo.description,
        keywords: seo.keywords,
    };
}
