"use server";

import {
    loadContentPreviewRevisions,
    restoreContentPreviewRevision,
    saveContentDraft,
    type RestoreRevisionResult,
    type SaveDraftInput,
    type SaveDraftResult,
} from "@/lib/load-content";
import type { ContentRevision } from "@/lib/content/types";

/**
 * Live editor save. The token comes from the page URL (a bearer secret) and the domain
 * re-checks it, the staff role and the version on every call.
 *
 * ponytail: the edit token sits in the URL, so it can reach browser history and logs.
 * Upgrade path: exchange it once for an httpOnly cookie on first load and drop it from the URL.
 */
export async function saveDraftFromPreview(token: string, input: SaveDraftInput): Promise<SaveDraftResult> {
    if (!token || !Number.isInteger(input.version) || input.version < 1) {
        return { ok: false, kind: "invalid" };
    }

    return saveContentDraft(token, input);
}

export async function listRevisionsFromPreview(token: string): Promise<ContentRevision[] | null> {
    if (!token) {
        return null;
    }

    return loadContentPreviewRevisions(token);
}

export async function restoreRevisionFromPreview(
    token: string,
    revisionId: string,
): Promise<RestoreRevisionResult> {
    if (!token || !revisionId) {
        return { ok: false, kind: "invalid" };
    }

    return restoreContentPreviewRevision(token, revisionId);
}
