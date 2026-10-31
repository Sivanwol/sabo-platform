import { ErrorCode, ServiceCode } from "@sabo/ts-contracts";
import { z } from "zod";
import { correlationHeaders } from "./correlation";
import { readEnvelope, type Envelope } from "./envelope";
import {
    contentFooterSchema,
    contentPageSchema,
    contentRevisionsSchema,
    type ContentFooter,
    type ContentPage,
    type ContentRevision,
} from "./content/types";

function apiBase(): string {
    const rawBase = process.env.PLATFORM_API_URL;

    if (!rawBase) {
        throw new Error("PLATFORM_API_URL is not configured");
    }

    // Railway RAILWAY_PUBLIC_DOMAIN is host-only; Docker/local already includes the scheme.
    return /^https?:\/\//i.test(rawBase) ? rawBase.replace(/\/$/, "") : `https://${rawBase}`;
}

/** Reads one content endpoint. Returns null when platform-api answers NOT_FOUND. */
async function fetchContent<T>(
    path: string,
    service: number,
    schema: z.ZodType<T>,
    init: RequestInit & { next?: { tags: string[] } },
): Promise<T | null> {
    // Unreachable API (PR build host, local without platform-api) must not crash prerender.
    let response: Response;
    try {
        response = await fetch(`${apiBase()}${path}`, {
            ...init,
            headers: correlationHeaders(),
        });
    } catch {
        return null;
    }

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

export type SaveDraftInput = {
    version: number;
    content: unknown;
    revisionKind: "manual" | "autosave";
};

export type SaveDraftFailure = "conflict" | "expired" | "invalid" | "rate_limited" | "error";

export type SaveDraftResult = { ok: true; version: number } | { ok: false; kind: SaveDraftFailure };

/**
 * Maps a platform-api failure to what the editor shows. The domain answers 403 for an
 * expired token or a staff user who lost the role, 409 for a stale version.
 */
export function classifySaveFailure(status: number, code: string | undefined): SaveDraftFailure {
    if (status === 409 || code === ErrorCode.CONFLICT_STALE) return "conflict";
    if (status === 403 || status === 404 || code === ErrorCode.PERMISSION_DENIED || code === ErrorCode.FORBIDDEN || code === ErrorCode.NOT_FOUND) {
        return "expired";
    }
    if (status === 422 || code === ErrorCode.VALIDATION_FAILED) return "invalid";
    if (status === 429 || code === ErrorCode.RATE_LIMITED) return "rate_limited";

    return "error";
}

/** Saves the draft through an edit token. Never throws: network and parse errors are `error`. */
export async function saveContentDraft(token: string, input: SaveDraftInput): Promise<SaveDraftResult> {
    try {
        const response = await fetch(`${apiBase()}/api/content/preview/${encodeURIComponent(token)}/draft`, {
            method: "PUT",
            cache: "no-store",
            headers: {
                ...correlationHeaders(),
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify({
                version: input.version,
                content: input.content,
                revision_kind: input.revisionKind,
            }),
        });
        const body = (await response.json()) as Envelope<unknown>;

        if (!response.ok || !body.status) {
            return { ok: false, kind: classifySaveFailure(response.status, body.errors?.[0]?.code) };
        }

        const saved = z.object({ version: z.number().int() }).parse(readEnvelope(body, ServiceCode.GUEST_CONTENT_PAGE_PREVIEW_SAVE));

        return { ok: true, version: saved.version };
    } catch {
        return { ok: false, kind: "error" };
    }
}

/**
 * Dummy slug for Next.js Cache Components `generateStaticParams`.
 * Must never hit platform-api — there is no published page with this slug.
 */
export const CONTENT_STATIC_PLACEHOLDER_SLUG = "__placeholder__";

/** Published page by slug. Cached under the `content` tag. */
export function loadContentPage(slug: string): Promise<ContentPage | null> {
    if (slug === CONTENT_STATIC_PLACEHOLDER_SLUG) {
        return Promise.resolve(null);
    }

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

/** Revision list behind a preview token. Never cached. */
export async function loadContentPreviewRevisions(token: string): Promise<ContentRevision[] | null> {
    const data = await fetchContent(
        `/api/content/preview/${encodeURIComponent(token)}/revisions`,
        ServiceCode.GUEST_CONTENT_PAGE_PREVIEW_REVISIONS,
        contentRevisionsSchema,
        { cache: "no-store" },
    );

    return data?.items ?? null;
}

export type RestoreRevisionResult =
    | { ok: true; version: number; content: ContentPage["content"] }
    | { ok: false; kind: SaveDraftFailure };

/** Restore a revision through an edit token. Creates a new draft version from that point. */
export async function restoreContentPreviewRevision(
    token: string,
    revisionId: string,
): Promise<RestoreRevisionResult> {
    try {
        const response = await fetch(
            `${apiBase()}/api/content/preview/${encodeURIComponent(token)}/revisions/${encodeURIComponent(revisionId)}/restore`,
            {
                method: "POST",
                cache: "no-store",
                headers: {
                    ...correlationHeaders(),
                    Accept: "application/json",
                },
            },
        );
        const body = (await response.json()) as Envelope<unknown>;

        if (!response.ok || !body.status) {
            return { ok: false, kind: classifySaveFailure(response.status, body.errors?.[0]?.code) };
        }

        const page = contentPageSchema.parse(
            readEnvelope(body, ServiceCode.GUEST_CONTENT_PAGE_PREVIEW_RESTORE),
        );

        return { ok: true, version: page.version ?? 1, content: page.content };
    } catch {
        return { ok: false, kind: "error" };
    }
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

        return footer ?? { links: [], contact: { email: null, phone: null, whatsapp: null } };
    } catch {
        // ponytail: footer links are decoration; upgrade to a logged failure once Nightwatch is wired in Next
        return { links: [], contact: { email: null, phone: null, whatsapp: null } };
    }
}
