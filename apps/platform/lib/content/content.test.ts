import { describe, expect, it } from "vitest";
import { toMarkdown } from "@sabo/content-blocks/to-markdown";
import { safeHref } from "@sabo/content-blocks/safe-href";
import { normalizePuckData } from "@sabo/content-blocks/normalize";
import { puckDataSchema } from "@sabo/content-blocks/schemas";
import { contentJsonLd } from "./json-ld";
import { markdownSlug } from "./markdown-path";
import { contentMetadata } from "./metadata";
import { contentPageSchema, type ContentPage } from "./types";

const page: ContentPage = {
    id: 1,
    title: "אודות",
    slug: "about",
    content: {
        root: { props: {} },
        content: [
            { type: "Title", props: { id: "t1", text: "שלום", level: "h1" } },
            { type: "QA", props: { id: "q1", items: [{ question: "למה?", answer: "כי." }] } },
            { type: "YouTube", props: { id: "y1", video_id: "dQw4w9WgXcQ" } },
            { type: "Cta", props: { id: "c1", label: "לחצו", href: "javascript:alert(1)" } },
        ],
    },
    seo: {
        title: "אודות סאבו",
        description: "תיאור",
        keywords: "",
        canonical_url: null,
        canonical: null,
        og_title: "",
        og_description: "",
        og_image_path: null,
        og_image: null,
        og_image_alt: "",
        og_type: "website",
        robots: "",
        noindex: false,
        twitter_card: "summary_large_image",
        schema_type: "WebPage",
        faq: [],
    },
    published_at: "2026-10-01T00:00:00Z",
    updated_at: null,
};

describe("content page helpers", () => {
    it("builds WebPage, Breadcrumb, FAQPage and VideoObject nodes", () => {
        const types = contentJsonLd(page, "https://sabo.test").map((node) => node["@type"]);

        expect(types).toEqual(["WebPage", "BreadcrumbList", "FAQPage", "VideoObject"]);
    });

    it("omits FAQPage and VideoObject when the page has no such blocks", () => {
        const plain = { ...page, content: { root: {}, content: [page.content.content[0]] } };

        expect(contentJsonLd(plain, "").map((node) => node["@type"])).toEqual(["WebPage", "BreadcrumbList"]);
    });

    it("marks previews and noindex pages as not indexable", () => {
        expect(contentMetadata(page).robots).toBeUndefined();
        expect(contentMetadata(page, { preview: true }).robots).toEqual({ index: false, follow: false });
        expect(contentMetadata({ ...page, seo: { ...page.seo, noindex: true } }).robots).toEqual({
            index: false,
            follow: false,
        });
    });

    it("rewrites only single-segment .md paths", () => {
        expect(markdownSlug("/about.md")).toBe("about");
        expect(markdownSlug("/%D7%90%D7%95%D7%93%D7%95%D7%AA.md")).toBe("אודות");
        expect(markdownSlug("/a/b.md")).toBeNull();
        expect(markdownSlug("/about")).toBeNull();
    });

    it("exports markdown without unsafe links", () => {
        const markdown = toMarkdown(page.title, page.content);

        expect(markdown).toContain("# אודות");
        expect(markdown).toContain("# שלום");
        expect(markdown).toContain("### למה?");
        expect(markdown).not.toContain("javascript:");
    });

    it("turns PHP empty arrays into Puck maps", () => {
        const loose = { root: { props: [] }, content: [], zones: [] };

        expect(normalizePuckData(loose)).toEqual({ root: { props: {} }, content: [], zones: {} });
        expect(contentPageSchema.parse({ ...page, content: loose }).content.zones).toEqual({});
    });

    it("accepts Puck documents with block ids and rejects unknown blocks", () => {
        expect(puckDataSchema.safeParse(page.content).success).toBe(true);
        expect(puckDataSchema.safeParse({ root: {}, content: [{ type: "Nope", props: {} }] }).success).toBe(false);
        expect(safeHref("javascript:alert(1)")).toBeUndefined();
    });

    it("accepts Columns and Table and exports their markdown", () => {
        const withLayout = {
            root: { props: {} },
            content: [
                {
                    type: "Columns" as const,
                    props: {
                        columns: "2" as const,
                        left: [{ type: "Title", props: { text: "עמודה", level: "h2" } }],
                        right: [],
                    },
                },
                {
                    type: "Table" as const,
                    props: {
                        headers: [{ text: "A" }, { text: "B" }],
                        rows: [{ cells: [{ text: "1" }, { text: "2" }] }],
                    },
                },
            ],
        };

        expect(puckDataSchema.safeParse(withLayout).success).toBe(true);

        const markdown = toMarkdown("דף", withLayout);
        expect(markdown).toContain("## עמודה");
        expect(markdown).toContain("| A | B |");
        expect(markdown).toContain("| 1 | 2 |");
    });
});
