import { Puck } from '@puckeditor/core';
import type { Viewports } from '@puckeditor/core';
import '@puckeditor/core/puck.css';
import { contentBlocksConfig, normalizePuckData } from '@sabo/content-blocks';
import type { PuckData } from '@sabo/content-blocks';
import { createRoot } from 'react-dom/client';
import '../css/content-page-editor.css';

type EditorPayload = {
    content: PuckData;
    status: string;
};

type SaveResult = { ok?: boolean; version?: number; message?: string; conflict?: boolean };
type SaveKind = 'manual' | 'autosave';

type LivewireComponent = {
    call: (method: string, ...args: unknown[]) => Promise<unknown>;
    $set: (property: string, value: unknown, live?: boolean) => void;
};

declare global {
    interface Window {
        Livewire?: {
            find: (id: string) => LivewireComponent | undefined;
            on: (event: string, callback: (payload: { content: PuckData }) => void) => void;
        };
    }
}

// Autosave fires 5 minutes after the first unsaved change; typing more does not push it back.
const AUTOSAVE_MS = 5 * 60 * 1000;

const viewports: Viewports = [
    { width: 375, height: 'auto', label: 'נייד' },
    { width: 768, height: 'auto', label: 'טאבלט' },
    { width: 1280, height: 'auto', label: 'מחשב' },
];

function mount(): void {
    const root = document.getElementById('content-page-editor-root');

    if (!root || root.dataset.mounted === '1') {
        return;
    }

    const livewireId = root.dataset.livewireId;
    let payload: EditorPayload;

    try {
        payload = JSON.parse(root.dataset.payload ?? '') as EditorPayload;
    } catch {
        return;
    }

    if (!livewireId) {
        return;
    }

    root.dataset.mounted = '1';

    const reactRoot = createRoot(root);
    let data = normalizePuckData(payload.content) as PuckData;
    let revision = 0;
    let status = 'מוכן';
    let dirty = false;
    let timer: number | undefined;

    const call = (method: string, ...args: unknown[]) =>
        window.Livewire?.find(livewireId)?.call(method, ...args);

    // Deferred mirror (no request): the next Livewire call, e.g. publish or preview, saves it first.
    const mirror = () => window.Livewire?.find(livewireId)?.$set('pendingContent', data, false);

    const save = (kind: SaveKind) => {
        window.clearTimeout(timer);
        timer = undefined;
        dirty = false;
        status = 'שומר…';
        draw();

        const pending = call('saveEditor', data, kind) as Promise<SaveResult> | undefined;

        if (!pending) {
            dirty = true;
            status = 'שגיאת שמירה';
            draw();

            return;
        }

        void pending
            .then((result) => {
                if (result?.ok) {
                    status = result.message ?? 'נשמר';
                } else {
                    // A conflict reloads the latest draft server-side, so there is nothing left to retry.
                    dirty = !result?.conflict;
                    status = result?.message ?? 'שגיאת שמירה';
                }
            })
            .catch(() => {
                dirty = true;
                status = 'שגיאת שמירה';
            })
            .finally(() => {
                if (dirty) {
                    mirror();
                    timer ??= window.setTimeout(() => save('autosave'), AUTOSAVE_MS);
                }

                draw();
            });
    };

    const onChange = (next: PuckData) => {
        data = next;
        dirty = true;
        status = 'שינויים שלא נשמרו';
        mirror();
        timer ??= window.setTimeout(() => save('autosave'), AUTOSAVE_MS);
        draw();
    };

    // Ctrl/Cmd+S saves manually, also from inside Puck's canvas iframe (its key events don't reach this page).
    const onKey = (event: KeyboardEvent) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
            save('manual');
        }
    };
    const boundDocs = new WeakSet<Document>();
    const bindKeys = (doc: Document | null | undefined) => {
        if (doc && !boundDocs.has(doc)) {
            boundDocs.add(doc);
            doc.addEventListener('keydown', onKey);
        }
    };

    window.addEventListener('beforeunload', (event) => {
        if (dirty) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    const openPreview = () => {
        // Open synchronously so popup blockers allow it, then point it at the minted URL.
        const tab = window.open('', '_blank');
        void (call('previewUrl') as Promise<string> | undefined)?.then((url) => {
            if (tab && url) {
                tab.location.href = url;
            } else {
                tab?.close();
            }
        });
    };

    function draw(): void {
        reactRoot.render(
            <div className="flex h-full min-h-[min(780px,calc(100vh-12rem))] flex-col bg-white text-black" dir="rtl">
                <div className="flex items-center justify-between border-b border-gray-200 bg-white px-4 py-2 text-sm text-black">
                    <div className="flex items-center gap-3">
                        <span className="rounded-full bg-gray-100 px-3 py-1 font-medium text-black">
                            {payload.status}
                        </span>
                        <span className={dirty ? 'text-amber-700' : 'text-gray-700'} role="status">
                            {status}
                        </span>
                    </div>
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => save('manual')}
                            className="rounded-full border border-black bg-white px-4 py-1.5 text-black"
                        >
                            שמירה
                        </button>
                        <button
                            type="button"
                            onClick={openPreview}
                            className="rounded-full bg-black px-4 py-1.5 text-white"
                        >
                            תצוגה מקדימה
                        </button>
                    </div>
                </div>
                <div className="min-h-0 flex-1">
                    <Puck
                        key={revision}
                        config={contentBlocksConfig}
                        data={data}
                        viewports={viewports}
                        // Publishing lives in the Filament header, so hide Puck's own button.
                        overrides={{ headerActions: () => <></> }}
                        onChange={(next) => onChange(next as PuckData)}
                    />
                </div>
            </div>,
        );
        bindKeys(root?.querySelector('iframe')?.contentDocument);
    }

    // Publish, preview and live edit saved the mirrored changes server-side; nothing is left to autosave.
    window.Livewire?.on('content-editor-saved', () => {
        window.clearTimeout(timer);
        timer = undefined;
        dirty = false;
        status = 'נשמר';
        draw();
    });

    // Restore / republish / version conflict replace the draft on the server; remount Puck with it.
    window.Livewire?.on('content-editor-reset', ({ content }) => {
        window.clearTimeout(timer);
        timer = undefined;
        dirty = false;
        data = normalizePuckData(content) as PuckData;
        revision += 1;
        status = 'נטען מחדש';
        draw();
    });

    bindKeys(document);
    draw();
}

document.addEventListener('DOMContentLoaded', mount);
document.addEventListener('livewire:navigated', mount);
mount();
