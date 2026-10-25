'use client';

import { DropZone, usePuck } from '@puckeditor/core';
import { cellZoneKey, shiftCellZones } from '../zone-keys';
import type { GridProps } from '../types';

const MAX_COLS = 4;
const MAX_ROWS = 3;

type Props = GridProps & { id?: string; editing?: boolean };

/** Layout grid: each cell is a drop zone. Rows and columns can grow while editing. */
export function GridBlock({
    id = 'grid',
    columns = '2',
    rows = '1',
    editing = false,
}: Props) {
    const colCount = clamp(Number(columns), 2, MAX_COLS);
    const rowCount = clamp(Number(rows), 1, MAX_ROWS);
    const dispatch = usePuckOptional();

    const reshape = (
        nextCols: number,
        nextRows: number,
        axis: 'row' | 'col',
        at: number,
        delta: 1 | -1,
    ) => {
        if (!dispatch) {
            return;
        }

        dispatch({
            type: 'setData',
            data: (prev) => {
                const content = [...(prev.content ?? [])];
                const index = content.findIndex(
                    (block) => block.type === 'Grid' && String(block.props?.id ?? '') === id,
                );

                if (index < 0) {
                    return prev;
                }

                const block = content[index]!;
                content[index] = {
                    ...block,
                    props: {
                        ...block.props,
                        columns: String(nextCols),
                        rows: String(nextRows),
                    },
                };

                return {
                    content,
                    zones: shiftCellZones(
                        (prev.zones ?? {}) as Record<string, unknown>,
                        id,
                        axis,
                        at,
                        delta,
                    ),
                };
            },
        });
    };

    return (
        <div className="space-y-2" dir="rtl" data-grid-cols={colCount} data-grid-rows={rowCount}>
            {editing ? (
                <div className="flex flex-wrap gap-2 text-xs">
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => reshape(colCount + 1, rowCount, 'col', 0, 1)}
                        disabled={colCount >= MAX_COLS}
                    >
                        עמודה לפני
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => reshape(colCount + 1, rowCount, 'col', colCount, 1)}
                        disabled={colCount >= MAX_COLS}
                    >
                        עמודה אחרי
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => reshape(colCount - 1, rowCount, 'col', colCount - 1, -1)}
                        disabled={colCount <= 2}
                    >
                        מחיקת עמודה
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => reshape(colCount, rowCount + 1, 'row', 0, 1)}
                        disabled={rowCount >= MAX_ROWS}
                    >
                        שורה לפני
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => reshape(colCount, rowCount + 1, 'row', rowCount, 1)}
                        disabled={rowCount >= MAX_ROWS}
                    >
                        שורה אחרי
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => reshape(colCount, rowCount - 1, 'row', rowCount - 1, -1)}
                        disabled={rowCount <= 1}
                    >
                        מחיקת שורה
                    </button>
                </div>
            ) : null}

            <div
                className="grid gap-4"
                style={{ gridTemplateColumns: `repeat(${colCount}, minmax(0, 1fr))` }}
            >
                {Array.from({ length: rowCount * colCount }, (_, index) => {
                    const row = Math.floor(index / colCount);
                    const col = index % colCount;

                    return (
                        <div
                            key={`${row}-${col}`}
                            className="min-h-16 min-w-0 space-y-2 rounded border border-dashed border-sabo-border p-2"
                        >
                            <DropZone zone={cellZoneKey(id, row, col)} minEmptyHeight={64} />
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

function usePuckOptional() {
    try {
        return usePuck().dispatch;
    } catch {
        return null;
    }
}

function clamp(value: number, min: number, max: number): number {
    if (!Number.isFinite(value)) {
        return min;
    }

    return Math.min(max, Math.max(min, Math.round(value)));
}
