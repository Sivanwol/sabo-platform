import { safeJsonLd } from "@sabo/content-blocks/safe-json-ld";
import type { HeadDocument } from "@/lib/head";

type HeadJsonLdProps = {
    head: HeadDocument;
};

/** Renders JSON-LD schemas from a laravel/head toArray() document. */
export function HeadJsonLd({ head }: HeadJsonLdProps) {
    const schemas = head.schemas ?? [];
    if (schemas.length === 0) {
        return null;
    }

    const graph = schemas.length === 1 ? schemas[0] : { "@context": "https://schema.org", "@graph": schemas };

    return (
        <script
            type="application/ld+json"
            // safeJsonLd escapes `<` so the payload cannot break out of the script tag.
            dangerouslySetInnerHTML={{ __html: safeJsonLd(graph) }}
        />
    );
}
