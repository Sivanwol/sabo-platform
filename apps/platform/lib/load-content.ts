import { ServiceCode } from "@sabo/ts-contracts";
import { z } from "zod";
import { correlationHeaders } from "./correlation";
import { readEnvelope, type Envelope } from "./envelope";
import {
    contentFooterSchema,
    contentPageSchema,
    type ContentFooter,
    type ContentPage,
} from "./content/types";

/** Reads one content endpoint. Returns null when platform-api answers NOT_FOUND. */
async function fetchContent<T>(
    path: string,
    service: number,
    schema: z.ZodType<T>,
    init: RequestInit & { next?: { tags: string[] } },
): Promise<T | null> {
    const rawBase = process.env.PLATFORM_API_URL;

    if (!rawBase) {
        throw new Error("PLATFORM_API_URL is not configured");
    }

    // Railway RAILWAY_PUBLIC_DOMAIN is host-only; Docker/local already includes the scheme.
    const base = /^https?:\/\//i.test(rawBase) ? rawBase.replace(/\/$/, "") : `https://${rawBase}`;

    const response = await fetch(`${base}${path}`, {
        ...init,
        headers: correlationHeaders(),
    });

    // Non-JSON / HTML 404s (wrong PLATFORM_API_URL during PR builds) must not crash prerender.
    let body: Envelope<unknown>;
    try {
        body = (await response.json()) as Envelope<unknown>;
    } catch {
        return null;
    }

    if (response.status === 404 || body.errors?.[0]?.code === "NOT_FOUND") {
        return null;
    }

    try {
        return schema.parse(readEnvelope(body, service));
    } catch {
        return null;
    }
}

/** Published page by slug. Cached under the `content` tag. */
export function loadContentPage(slug: string): Promise<ContentPage | null> {
    return fetchContent(
        `/api/content/pages/${encodeURIComponent(slug)}`,
        ServiceCode.GUEST_CONTENT_PAGE_SHOW,
        contentPageSchema,
        { next: { tags: ["content"] } },
    );
}

/** Draft preview by signed token. Never cached. */
export function loadContentPreview(token: string): Promise<ContentPage | null> {
    return fetchContent(
        `/api/content/preview/${encodeURIComponent(token)}`,
        ServiceCode.GUEST_CONTENT_PAGE_PREVIEW,
        contentPageSchema,
        { cache: "no-store" },
    );
}

/** Markdown of a published page, rendered by the domain. */
export async function loadContentMarkdown(slug: string): Promise<string | null> {
    const data = await fetchContent(
        `/api/content/pages/${encodeURIComponent(slug)}/markdown`,
        ServiceCode.GUEST_CONTENT_PAGE_MARKDOWN,
        z.object({ markdown: z.string() }),
        { next: { tags: ["content"] } },
    );

    return data?.markdown ?? null;
}

/** CMS footer links. A failing API must not take the page down, so errors give no links. */
export async function loadContentFooter(): Promise<ContentFooter> {
    try {
        const footer = await fetchContent(
            "/api/content/footer",
            ServiceCode.GUEST_FOOTER,
            contentFooterSchema,
            { next: { tags: ["content"] } },
        );

        return footer ?? { links: [] };
    } catch {
        // ponytail: footer links are decoration; upgrade to a logged failure once Nightwatch is wired in Next
        return { links: [] };
    }
}
