import type { ContentPage } from "./types";

type Node = Record<string, unknown>;

function blocks(page: ContentPage, type: string): Record<string, unknown>[] {
    return page.content.content.filter((block) => block.type === type).map((block) => block.props);
}

function items(props: Record<string, unknown>): Record<string, unknown>[] {
    return Array.isArray(props.items) ? (props.items as Record<string, unknown>[]) : [];
}

/**
 * schema.org graph for a content page: WebPage, BreadcrumbList, plus FAQPage
 * (Q&A blocks) and one VideoObject per YouTube block when present.
 */
export function contentJsonLd(page: ContentPage, siteUrl: string): Node[] {
    const origin = siteUrl.replace(/\/$/, "");
    const url = `${origin}/${encodeURIComponent(page.slug)}`;
    const title = page.seo.title || page.title;
    const graph: Node[] = [
        {
            "@type": "WebPage",
            "@id": url,
            url,
            name: title,
            description: page.seo.description || undefined,
            inLanguage: "he",
            datePublished: page.published_at || undefined,
            dateModified: page.updated_at || undefined,
        },
        {
            "@type": "BreadcrumbList",
            itemListElement: [
                { "@type": "ListItem", position: 1, name: "Sabo", item: origin || "/" },
                { "@type": "ListItem", position: 2, name: page.title, item: url },
            ],
        },
    ];

    const questions = blocks(page, "QA").flatMap(items);

    if (questions.length > 0) {
        graph.push({
            "@type": "FAQPage",
            mainEntity: questions.map((item) => ({
                "@type": "Question",
                name: String(item.question ?? ""),
                acceptedAnswer: { "@type": "Answer", text: String(item.answer ?? "") },
            })),
        });
    }

    for (const video of blocks(page, "YouTube")) {
        const id = String(video.video_id ?? "");

        graph.push({
            "@type": "VideoObject",
            name: title,
            description: page.seo.description || title,
            thumbnailUrl: `https://i.ytimg.com/vi/${id}/hqdefault.jpg`,
            embedUrl: `https://www.youtube-nocookie.com/embed/${id}`,
            uploadDate: page.published_at || page.updated_at || undefined,
        });
    }

    return graph;
}
