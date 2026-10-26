"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { saveDraftFromPreview } from "@/app/preview/content/[token]/actions";
import type { SaveDraftFailure } from "@/lib/load-content";

/** Autosave runs this long after the first unsaved change. Typing does not push it back. */
export const AUTOSAVE_MS = 5 * 60 * 1000;

export type DraftStatus = "saved" | "dirty" | "saving" | SaveDraftFailure;

type Options = { token: string; version: number; enabled: boolean };

/**
 * Save policy of the live editor: a 5 minute autosave while dirty, manual saves, and a
 * leave warning. A conflict or an expired token stops every further save.
 */
export function useDraftSave({ token, version, enabled }: Options) {
    const [status, setStatus] = useState<DraftStatus>("saved");
    const [savedAt, setSavedAt] = useState<string | null>(null);
    const versionRef = useRef(version);
    const savedJson = useRef("");
    const latest = useRef<unknown>(null);
    const timer = useRef<number | undefined>(undefined);
    const saving = useRef(false);
    const blocked = useRef(false);
    // The autosave timer outlives renders, so it calls the latest save through a ref.
    const saveRef = useRef<((kind: "manual" | "autosave") => Promise<void>) | undefined>(undefined);

    // ponytail: dirty is a JSON compare per change; a very large document would want a revision counter.
    const isDirty = () => latest.current !== null && JSON.stringify(latest.current) !== savedJson.current;

    const save = useCallback(
        async (kind: "manual" | "autosave") => {
            window.clearTimeout(timer.current);
            timer.current = undefined;

            if (!enabled || blocked.current || saving.current || !isDirty()) {
                return;
            }

            const sent = latest.current;
            const sentJson = JSON.stringify(sent);
            saving.current = true;
            setStatus("saving");

            const result = await saveDraftFromPreview(token, {
                version: versionRef.current,
                content: sent,
                revisionKind: kind,
            }).catch(() => ({ ok: false as const, kind: "error" as const }));
            saving.current = false;

            if (result.ok) {
                versionRef.current = result.version;
                savedJson.current = sentJson;
                setSavedAt(
                    new Date().toLocaleTimeString("he-IL", { hour: "2-digit", minute: "2-digit" }),
                );
                setStatus(isDirty() ? "dirty" : "saved");
            } else {
                blocked.current = result.kind === "conflict" || result.kind === "expired";
                setStatus(result.kind);
            }

            // Edits made while saving, or a transient failure, still need a save.
            if (!blocked.current && isDirty()) {
                timer.current = window.setTimeout(() => void saveRef.current?.("autosave"), AUTOSAVE_MS);
            }
        },
        [enabled, token],
    );

    useEffect(() => {
        saveRef.current = save;
    }, [save]);

    /** Puck data right after mount, before any edit. Puck normalizes ids, so the server copy is not the baseline. */
    const baseline = useCallback((data: unknown) => {
        savedJson.current = JSON.stringify(data);
        latest.current = data;
    }, []);

    /** After a restore (or external version bump), adopt the new lock and treat `data` as saved. */
    const adopt = useCallback((nextVersion: number, data: unknown) => {
        versionRef.current = nextVersion;
        blocked.current = false;
        savedJson.current = JSON.stringify(data);
        latest.current = data;
        setSavedAt(null);
        setStatus("saved");
        window.clearTimeout(timer.current);
        timer.current = undefined;
    }, []);

    const change = useCallback(
        (data: unknown) => {
            if (!enabled || blocked.current) {
                return;
            }

            latest.current = data;

            if (!isDirty()) {
                window.clearTimeout(timer.current);
                timer.current = undefined;
                if (!saving.current) setStatus("saved");

                return;
            }

            if (!saving.current) setStatus("dirty");
            timer.current ??= window.setTimeout(() => void saveRef.current?.("autosave"), AUTOSAVE_MS);
        },
        [enabled],
    );

    useEffect(() => {
        const warn = (event: BeforeUnloadEvent) => {
            if (isDirty() || saving.current) {
                event.preventDefault();
            }
        };
        window.addEventListener("beforeunload", warn);

        return () => {
            window.removeEventListener("beforeunload", warn);
            window.clearTimeout(timer.current);
        };
    }, []);

    /** Ctrl/Cmd+S. Attach to the host window and to the canvas iframe document. */
    const onKeyDown = useCallback(
        (event: KeyboardEvent) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "s") {
                event.preventDefault();
                void save("manual");
            }
        },
        [save],
    );

    return { status, savedAt, baseline, adopt, change, save, onKeyDown };
}
