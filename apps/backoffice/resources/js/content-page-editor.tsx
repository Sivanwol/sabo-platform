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

type SaveResult = { ok?: boolean; version?: number; message?: string };

type LivewireComponent = {
    call: (method: string, ...args: unknown[]) => Promise<unknown>;
};

declare global {
    interface Window {
        Livewire?: {
            find: (id: string) => LivewireComponent | undefined;
            on: (event: string, callback: (payload: { content: PuckData }) => void) => void;
        };
    }
}

const AUTOSAVE_MS = 2000;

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
    let timer: number | undefined;

    const call = (method: string, ...args: unknown[]) =>
        window.Livewire?.find(livewireId)?.call(method, ...args);

    const save = () => {
        const pending = call('saveEditor', data) as Promise<SaveResult> | undefined;

        if (!pending) {
            status = 'שגיאת שמירה';
            draw();

            return;
        }

        void pending
            .then((result) => {
                status = result?.ok ? (result.message ?? 'נשמר') : (result?.message ?? 'שגיאת שמירה');
            })
            .catch(() => {
                status = 'שגיאת שמירה';
            })
            .finally(draw);
    };

    // 2s debounce: every Puck change restarts the timer, only the last one is sent.
    const onChange = (next: PuckData) => {
        data = next;
        status = 'שומר…';
        window.clearTimeout(timer);
        timer = window.setTimeout(save, AUTOSAVE_MS);
        draw();
    };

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
            <div className="flex h-[780px] flex-col" dir="rtl">
                <div className="flex items-center justify-between border-b border-gray-200 px-4 py-2 text-sm">
                    <div className="flex items-center gap-3">
                        <span className="rounded-full bg-gray-100 px-3 py-1 font-medium">{payload.status}</span>
                        <span className="text-gray-600" role="status">
                            {status}
                        </span>
                    </div>
                    <button
                        type="button"
                        onClick={openPreview}
                        className="rounded-full bg-black px-4 py-1.5 text-white"
                    >
                        תצוגה מקדימה
                    </button>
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
    }

    // Restore / republish replace the draft on the server; remount Puck with it.
    window.Livewire?.on('content-editor-reset', ({ content }) => {
        window.clearTimeout(timer);
        data = normalizePuckData(content) as PuckData;
        revision += 1;
        status = 'נטען מחדש';
        draw();
    });

    draw();
}

document.addEventListener('DOMContentLoaded', mount);
document.addEventListener('livewire:navigated', mount);
mount();
