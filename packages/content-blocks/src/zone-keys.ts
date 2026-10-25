/** Zone key for a table or grid body cell. */
export function cellZoneKey(blockId: string, row: number, col: number): string {
    return `${blockId}:cell:${row}:${col}`;
}

/**
 * Remap zone keys when inserting or deleting a row/column.
 * Only keys belonging to this block are touched.
 */
export function shiftCellZones(
    zones: Record<string, unknown> | undefined,
    blockId: string,
    axis: 'row' | 'col',
    index: number,
    delta: 1 | -1,
): Record<string, unknown> {
    const next: Record<string, unknown> = { ...(zones ?? {}) };
    const prefix = `${blockId}:cell:`;
    const entries = Object.entries(next).filter(([key]) => key.startsWith(prefix));

    for (const [key] of entries) {
        delete next[key];
    }

    for (const [key, value] of entries) {
        const parts = key.slice(prefix.length).split(':');
        const row = Number(parts[0]);
        const col = Number(parts[1]);

        if (!Number.isFinite(row) || !Number.isFinite(col)) {
            next[key] = value;

            continue;
        }

        if (delta === -1 && ((axis === 'row' && row === index) || (axis === 'col' && col === index))) {
            continue;
        }

        let r = row;
        let c = col;

        if (axis === 'row' && row >= index) {
            r = row + delta;
        }

        if (axis === 'col' && col >= index) {
            c = col + delta;
        }

        next[cellZoneKey(blockId, r, c)] = value;
    }

    return next;
}
