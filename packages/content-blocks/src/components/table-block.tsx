'use client';

import { DropZone, usePuck } from '@puckeditor/core';
import type { ReactNode } from 'react';
import {
    resolveTableStyles,
    TEXT_SIZE_CLASS,
    type TableStyleProps,
} from '../table-styles';
import type { TableProps } from '../types';
import { cellZoneKey, shiftCellZones } from '../zone-keys';

const MAX_COLS = 6;
const MAX_ROWS = 12;

type Props = TableProps &
    TableStyleProps & {
        id?: string;
        editing?: boolean;
    };

function cellText(value: ReactNode): ReactNode {
    return value ?? '';
}

/** Content table: text headers, drop-in body cells, insert/delete while editing. */
export function TableBlock({
    id = 'table',
    headers,
    rows,
    look,
    textSize,
    textAlign,
    textWeight,
    borders,
    headerFill,
    rowStripe,
    editing = false,
}: Props) {
    const cols = Math.min(Math.max(headers.length, 1), MAX_COLS);
    const style = resolveTableStyles({
        look,
        textSize,
        textAlign,
        textWeight,
        borders,
        headerFill,
        rowStripe,
    });
    const dispatch = usePuckOptional();

    const mutate = (fn: (headers: { text: string }[], rows: { cells: { text: string }[] }[], zones: Record<string, unknown>) => {
        headers: { text: string }[];
        rows: { cells: { text: string }[] }[];
        zones: Record<string, unknown>;
    }) => {
        if (!dispatch) {
            return;
        }

        dispatch({
            type: 'setData',
            data: (prev) => {
                const content = [...(prev.content ?? [])];
                const index = content.findIndex(
                    (block) => block.type === 'Table' && String(block.props?.id ?? '') === id,
                );

                if (index < 0) {
                    return prev;
                }

                const block = content[index]!;
                const props = { ...(block.props ?? {}) };
                const currentHeaders = asTextCells(props.headers);
                const currentRows = asTextRows(props.rows, currentHeaders.length);
                const result = fn(
                    currentHeaders,
                    currentRows,
                    (prev.zones ?? {}) as Record<string, unknown>,
                );

                content[index] = {
                    ...block,
                    props: {
                        ...props,
                        headers: result.headers,
                        rows: result.rows,
                    },
                };

                return { content, zones: result.zones };
            },
        });
    };

    const insertCol = (at: number) => {
        if (cols >= MAX_COLS) {
            return;
        }

        mutate((headers, rows, zones) => ({
            headers: [
                ...headers.slice(0, at),
                { text: 'עמודה' },
                ...headers.slice(at),
            ],
            rows: rows.map((row) => ({
                cells: [
                    ...row.cells.slice(0, at),
                    { text: '' },
                    ...row.cells.slice(at),
                ],
            })),
            zones: shiftCellZones(zones, id, 'col', at, 1),
        }));
    };

    const deleteCol = (at: number) => {
        if (cols <= 1) {
            return;
        }

        mutate((headers, rows, zones) => ({
            headers: headers.filter((_, i) => i !== at),
            rows: rows.map((row) => ({
                cells: row.cells.filter((_, i) => i !== at),
            })),
            zones: shiftCellZones(zones, id, 'col', at, -1),
        }));
    };

    const insertRow = (at: number) => {
        if (rows.length >= MAX_ROWS) {
            return;
        }

        mutate((headers, currentRows, zones) => ({
            headers,
            rows: [
                ...currentRows.slice(0, at),
                { cells: Array.from({ length: headers.length }, () => ({ text: '' })) },
                ...currentRows.slice(at),
            ],
            zones: shiftCellZones(zones, id, 'row', at, 1),
        }));
    };

    const deleteRow = (at: number) => {
        if (rows.length <= 1) {
            return;
        }

        mutate((headers, currentRows, zones) => ({
            headers,
            rows: currentRows.filter((_, i) => i !== at),
            zones: shiftCellZones(zones, id, 'row', at, -1),
        }));
    };

    return (
        <div className="space-y-2" dir="rtl">
            {editing ? (
                <div className="flex flex-wrap gap-2 text-xs">
                    <span className="font-medium text-sabo-black">עמודות:</span>
                    <button type="button" className="rounded border px-2 py-0.5" onClick={() => insertCol(0)}>
                        לפני ראשונה
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => insertCol(cols)}
                        disabled={cols >= MAX_COLS}
                    >
                        אחרי אחרונה
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => deleteCol(cols - 1)}
                        disabled={cols <= 1}
                    >
                        מחיקת אחרונה
                    </button>
                    <span className="ms-2 font-medium text-sabo-black">שורות:</span>
                    <button type="button" className="rounded border px-2 py-0.5" onClick={() => insertRow(0)}>
                        לפני ראשונה
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => insertRow(rows.length)}
                        disabled={rows.length >= MAX_ROWS}
                    >
                        אחרי אחרונה
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-0.5"
                        onClick={() => deleteRow(rows.length - 1)}
                        disabled={rows.length <= 1}
                    >
                        מחיקת אחרונה
                    </button>
                </div>
            ) : null}

            <div className="overflow-x-auto">
                <table
                    className={`w-full border-collapse text-sabo-black ${TEXT_SIZE_CLASS[style.textSize]} ${
                        style.textAlign === 'center' ? 'text-center' : 'text-start'
                    } ${style.textWeight === 'bold' ? 'font-bold' : 'font-normal'}`}
                >
                    <thead>
                        <tr
                            className={`${style.borders ? 'border-b border-sabo-border' : ''} ${
                                style.headerFill ? 'bg-sabo-surface-muted' : ''
                            }`}
                        >
                            {Array.from({ length: cols }, (_, index) => (
                                <th key={index} scope="col" className="px-3 py-2 text-sm font-bold">
                                    {cellText(headers[index]?.text)}
                                    {editing ? (
                                        <div className="mt-1 flex flex-wrap gap-1 text-[10px] font-normal">
                                            <button type="button" onClick={() => insertCol(index)}>
                                                לפני
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => insertCol(index + 1)}
                                                disabled={cols >= MAX_COLS}
                                            >
                                                אחרי
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => deleteCol(index)}
                                                disabled={cols <= 1}
                                            >
                                                מחיקה
                                            </button>
                                        </div>
                                    ) : null}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.slice(0, MAX_ROWS).map((row, rowIndex) => (
                            <tr
                                key={rowIndex}
                                className={`${style.borders ? 'border-b border-sabo-border' : ''} ${
                                    style.rowStripe && rowIndex % 2 === 1 ? 'bg-sabo-surface-muted/60' : ''
                                }`}
                            >
                                {Array.from({ length: cols }, (_, cellIndex) => (
                                    <td key={cellIndex} className="px-3 py-2 align-top">
                                        <DropZone zone={cellZoneKey(id, rowIndex, cellIndex)} minEmptyHeight={48} />
                                        {typeof row.cells[cellIndex]?.text === 'string' &&
                                        String(row.cells[cellIndex]?.text ?? '').trim() !== '' ? (
                                            <p className="text-sabo-gray mt-1 text-xs">
                                                {cellText(row.cells[cellIndex]?.text)}
                                            </p>
                                        ) : null}
                                        {editing && cellIndex === 0 ? (
                                            <div className="mt-1 flex flex-wrap gap-1 text-[10px]">
                                                <button type="button" onClick={() => insertRow(rowIndex)}>
                                                    שורה לפני
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => insertRow(rowIndex + 1)}
                                                    disabled={rows.length >= MAX_ROWS}
                                                >
                                                    שורה אחרי
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => deleteRow(rowIndex)}
                                                    disabled={rows.length <= 1}
                                                >
                                                    מחיקת שורה
                                                </button>
                                            </div>
                                        ) : null}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

/** usePuck throws outside the editor; public Render has no store. */
function usePuckOptional() {
    try {
        return usePuck().dispatch;
    } catch {
        return null;
    }
}

function asTextCells(value: unknown): { text: string }[] {
    return Array.isArray(value)
        ? value.map((cell) => ({
              text:
                  typeof cell === 'object' && cell !== null
                      ? String((cell as { text?: unknown }).text ?? '')
                      : '',
          }))
        : [{ text: '' }];
}

function asTextRows(value: unknown, width: number): { cells: { text: string }[] }[] {
    const rows = Array.isArray(value) ? value : [];
    const w = Math.max(1, width);

    return (rows.length === 0 ? [{}] : rows).map((row) => {
        const cells = asTextCells(
            typeof row === 'object' && row !== null
                ? (row as { cells?: unknown }).cells
                : [],
        );

        return {
            cells: Array.from({ length: w }, (_, i) => cells[i] ?? { text: '' }),
        };
    });
}
