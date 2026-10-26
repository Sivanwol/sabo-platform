"use client";

import { createUsePuck, Puck, useGetPuck } from "@puckeditor/core";
import type { Config, Viewports } from "@puckeditor/core";
import "@puckeditor/core/puck.css";
import { studioContentBlocksConfig } from "@sabo/content-blocks/studio-config";
import type { PuckData } from "@sabo/content-blocks/types";
import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { useEffect, useMemo, useState } from "react";
import type { ReactNode } from "react";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { useDraftSave, type DraftStatus } from "@/components/content/use-draft-save";
import type { ContentFooter, ContentPage } from "@/lib/content/types";
import { marketingRoutes } from "@/lib/marketing-routes";

const usePuck = createUsePuck();

/** Desktop fills the pane; tablet/mobile keep fixed layout widths. */
const VIEWPORTS: Viewports = [
    { width: 375, height: "auto", label: "נייד" },
    { width: 768, height: "auto", label: "טאבלט" },
    { width: "100%", height: "auto", label: "מחשב" },
];

function statusLabel(status: DraftStatus, savedAt: string | null): string {
    if (status === "saved") {
        return savedAt ? `נשמר ב-${savedAt}` : "נשמר";
    }

    return (
        {
            dirty: "שינויים שלא נשמרו",
            saving: "שומר…",
            conflict: "התנגשות גרסאות",
            expired: "פג תוקף העריכה",
            invalid: "התוכן אינו תקין לשמירה",
            rate_limited: "יותר מדי שמירות, נסו שוב עוד רגע",
            error: "שגיאת שמירה",
        } as const
    )[status];
}

const STATUS_TONE: Record<DraftStatus, string> = {
    saved: "bg-green-100 text-green-800",
    dirty: "bg-sabo-yellow text-sabo-black",
    saving: "bg-gray-100 text-gray-700",
    conflict: "bg-red-100 text-red-800",
    expired: "bg-red-100 text-red-800",
    invalid: "bg-red-100 text-red-800",
    rate_limited: "bg-red-100 text-red-800",
    error: "bg-red-100 text-red-800",
};

const TABS = [
    { id: "add", label: "הוספה" },
    { id: "outline", label: "מבנה" },
    { id: "fields", label: "עריכה" },
] as const;
type TabId = (typeof TABS)[number]["id"];

const VIEW_ONLY = { drag: false, duplicate: false, delete: false, edit: false, insert: false };

/** The page as visitors see it: header, article, footer. Header and footer are not editable. */
function Canvas({ children, footer }: { children: ReactNode; footer: ContentFooter }) {
    const routes = marketingRoutes();

    return (
        <div
            className="@container/page min-h-svh bg-sabo-surface font-marketing text-sabo-black"
            dir="rtl"
        >
            <div inert className="relative min-h-[5.5rem] bg-gradient-to-b from-sabo-cream to-white pt-4 pb-4">
                <MarketingHeader routes={routes} showAudienceLinks={false} />
            </div>
            <article className="mx-auto w-full max-w-none px-4 pb-16 @3xl/page:px-8 @5xl/page:max-w-5xl">
                {children}
            </article>
            <div inert>
                <MarketingFooter
                    contact={footer.contact ?? { email: null, phone: null, whatsapp: null }}
                    routes={routes}
                    cmsLinks={footer.links}
                />
            </div>
        </div>
    );
}

/** Ctrl/Cmd+S inside the canvas iframe never reaches the host window, so listen on its document too. */
function IframeKeys({ document: frame, onKeyDown, children }: { document?: Document; onKeyDown: (e: KeyboardEvent) => void; children: ReactNode }) {
    useEffect(() => {
        frame?.addEventListener("keydown", onKeyDown);

        return () => frame?.removeEventListener("keydown", onKeyDown);
    }, [frame, onKeyDown]);

    return <>{children}</>;
}

type ShellProps = {
    editable: boolean;
    draft: ReturnType<typeof useDraftSave>;
};

/** Toolbar, sidebar and canvas. Lives inside `<Puck>` so it can read and drive the editor. */
function Shell({ editable, draft }: ShellProps) {
    const reduced = useReducedMotion();
    const getPuck = useGetPuck();
    const dispatch = usePuck((s) => s.dispatch);
    const ui = usePuck((s) => s.appState.ui);
    const [tab, setTab] = useState<TabId>("add");
    const live = ui.previewMode === "interactive";
    const itemSelected = ui.itemSelector !== null;
    const transition = reduced ? { duration: 0 } : { duration: 0.25, ease: [0.22, 1, 0.36, 1] as const };

    const { baseline } = draft;
    useEffect(() => baseline(getPuck().appState.data), [baseline, getPuck]);

    // Picking a block on the canvas jumps to its fields.
    const [wasSelected, setWasSelected] = useState(itemSelected);
    if (wasSelected !== itemSelected) {
        setWasSelected(itemSelected);
        if (itemSelected) setTab("fields");
    }

    const frameWidth = ui.viewports.current.width;
    const setWidth = (width: number | "100%") =>
        dispatch({
            type: "setUi",
            ui: (prev) => ({
                viewports: {
                    ...prev.viewports,
                    current: { width, height: "auto" as const },
                },
            }),
        });
    const setLive = (next: boolean) =>
        dispatch({ type: "setUi", ui: { previewMode: next ? "interactive" : "edit" } });

    return (
        <div className="flex h-svh flex-col bg-gray-100 text-sm" dir="rtl">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-2">
                <div className="relative flex items-center gap-1 rounded-full bg-gray-100 p-1" role="group" aria-label="תצוגת מכשיר">
                    {VIEWPORTS.map((viewport) => {
                        const active = ui.viewports.current.width === viewport.width;

                        return (
                            <button
                                key={String(viewport.width)}
                                type="button"
                                onClick={() => setWidth(viewport.width)}
                                aria-pressed={active}
                                className="relative z-10 rounded-full px-3 py-1.5 font-medium transition"
                            >
                                {active && !reduced ? (
                                    <motion.span
                                        layoutId="device-pill"
                                        className="absolute inset-0 -z-10 rounded-full bg-sabo-black"
                                        transition={transition}
                                    />
                                ) : null}
                                <span className={active ? "text-white" : "text-sabo-black hover:text-sabo-black/80"}>
                                    {viewport.label}
                                </span>
                            </button>
                        );
                    })}
                </div>
                <div className="flex items-center gap-3">
                    {editable ? (
                        <>
                            <span
                                role="status"
                                className={`rounded-full px-3 py-1 font-medium ${STATUS_TONE[draft.status]}`}
                            >
                                {statusLabel(draft.status, draft.savedAt)}
                            </span>
                            <button
                                type="button"
                                onClick={() => void draft.save("manual")}
                                disabled={draft.status === "saving" || draft.status === "conflict" || draft.status === "expired"}
                                className="rounded-full bg-sabo-black px-4 py-1.5 font-medium text-white disabled:opacity-40"
                            >
                                שמירה
                            </button>
                        </>
                    ) : (
                        <span className="rounded-full bg-gray-100 px-3 py-1 font-medium">צפייה בלבד</span>
                    )}
                    <div className="flex items-center gap-1 rounded-full bg-gray-100 p-1" role="group" aria-label="מצב עריכה">
                        <button
                            type="button"
                            disabled={!editable}
                            aria-pressed={!live}
                            title={
                                editable
                                    ? undefined
                                    : 'לעריכה חיה פתחו את הדף ממערכת הניהול דרך הכפתור «עריכה חיה»'
                            }
                            onClick={() => setLive(false)}
                            className="rounded-full px-3 py-1.5 font-medium transition aria-pressed:bg-sabo-black aria-pressed:text-white disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            עריכה
                        </button>
                        <button
                            type="button"
                            disabled={!editable}
                            aria-pressed={live}
                            title={
                                editable
                                    ? undefined
                                    : 'לעריכה חיה פתחו את הדף ממערכת הניהול דרך הכפתור «עריכה חיה»'
                            }
                            onClick={() => setLive(true)}
                            className="rounded-full px-3 py-1.5 font-medium transition aria-pressed:bg-sabo-red aria-pressed:text-white disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            חי
                        </button>
                    </div>
                </div>
            </div>

            {!editable ? (
                <div role="status" className="bg-sabo-yellow px-4 py-2 text-sabo-black">
                    זו תצוגה מקדימה בלבד. לעריכה חיה פתחו את הדף ממערכת הניהול דרך הכפתור «עריכה חיה» (לא «תצוגה מקדימה»).
                </div>
            ) : null}

            {draft.status === "conflict" ? (
                <div role="alert" className="flex items-center justify-between gap-3 bg-red-600 px-4 py-2 text-white">
                    <span>הדף עודכן במקום אחר. טענו מחדש כדי להמשיך (שינויים שלא נשמרו יאבדו).</span>
                    <button type="button" className="rounded-full bg-white px-3 py-1 font-medium text-red-700" onClick={() => window.location.reload()}>
                        טעינה מחדש
                    </button>
                </div>
            ) : null}
            {draft.status === "expired" ? (
                <div role="alert" className="bg-red-600 px-4 py-2 text-white">
                    תוקף העריכה פג. פתחו עריכה חיה מחדש ממערכת הניהול. שינויים שלא נשמרו לא נשמרו.
                </div>
            ) : null}

            <div className="flex min-h-0 flex-1">
                <AnimatePresence initial={false}>
                    {live ? null : (
                        <motion.aside
                            key="sidebar"
                            initial={{ width: 0, opacity: 0 }}
                            animate={{ width: 320, opacity: 1 }}
                            exit={{ width: 0, opacity: 0 }}
                            transition={transition}
                            className="shrink-0 overflow-hidden border-e border-gray-200 bg-white"
                        >
                            <div className="flex h-full w-80 flex-col">
                                <div className="flex border-b border-gray-200" role="tablist">
                                    {TABS.map((item) => (
                                        <button
                                            key={item.id}
                                            type="button"
                                            role="tab"
                                            aria-selected={tab === item.id}
                                            onClick={() => setTab(item.id)}
                                            className="flex-1 border-b-2 border-transparent px-3 py-2.5 font-medium aria-selected:border-sabo-red aria-selected:text-sabo-red"
                                        >
                                            {item.label}
                                        </button>
                                    ))}
                                </div>
                                <div className="min-h-0 flex-1 overflow-y-auto">
                                    {tab === "add" ? <Puck.Components /> : null}
                                    {tab === "outline" ? <Puck.Outline /> : null}
                                    {tab === "fields" ? <Puck.Fields /> : null}
                                </div>
                            </div>
                        </motion.aside>
                    )}
                </AnimatePresence>
                <div className="flex min-w-0 flex-1 justify-center overflow-auto bg-gray-200 p-4">
                    <motion.div
                        className="min-h-full overflow-hidden bg-white shadow-lg"
                        animate={{
                            width: frameWidth === "100%" ? "100%" : frameWidth,
                        }}
                        initial={false}
                        transition={reduced ? { duration: 0 } : { type: "spring", stiffness: 280, damping: 32 }}
                        style={{
                            width: frameWidth === "100%" ? "100%" : frameWidth,
                            maxWidth: "100%",
                        }}
                    >
                        <Puck.Preview />
                    </motion.div>
                </div>
            </div>
        </div>
    );
}

type DraftStudioProps = {
    token: string;
    page: ContentPage;
    footer: ContentFooter;
    /** False for a view token: Live only, no editing, no save. */
    editable: boolean;
};

/** Live draft editor: the real page in an iframe canvas with Puck's sidebar around it. */
export function DraftStudio({ token, page, footer, editable }: DraftStudioProps) {
    const draft = useDraftSave({ token, version: page.version ?? 1, enabled: editable });
    const { change, onKeyDown } = draft;

    const config = useMemo<Config>(
        () =>
            ({
                ...studioContentBlocksConfig,
                root: { render: ({ children }: { children: ReactNode }) => <Canvas footer={footer}>{children}</Canvas> },
            }) as unknown as Config,
        [footer],
    );

    useEffect(() => {
        window.addEventListener("keydown", onKeyDown);

        return () => window.removeEventListener("keydown", onKeyDown);
    }, [onKeyDown]);

    return (
        <Puck
            config={config}
            data={page.content as PuckData}
            viewports={VIEWPORTS}
            permissions={editable ? undefined : VIEW_ONLY}
            ui={{
                previewMode: editable ? "edit" : "interactive",
                viewports: { current: { width: "100%", height: "auto" }, controlsVisible: false, options: VIEWPORTS },
            }}
            onChange={change}
            overrides={{
                iframe: ({ children, document }) => (
                    <IframeKeys document={document} onKeyDown={onKeyDown}>
                        {children}
                    </IframeKeys>
                ),
            }}
        >
            <Shell editable={editable} draft={draft} />
        </Puck>
    );
}
