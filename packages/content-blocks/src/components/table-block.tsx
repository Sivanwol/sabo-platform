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
import { AxisActions } from './cell-rail';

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

/** Content table: text headers, drop-in body cells, side icon rail while editing. */
export function TableBlock({
    id = 'table',
    headers,
    rows,
    caption,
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

    type ZoneMap = NonNullable<Parameters<typeof shiftCellZones>[0]>;

    const mutate = (
        fn: (
            headers: { text: string }[],
            rows: { cells: { text: string }[] }[],
            zones: ZoneMap,
        ) => {
            headers: { text: string }[];
            rows: { cells: { text: string }[] }[];
            zones: ZoneMap;
        },
    ) => {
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
                const result = fn(currentHeaders, currentRows, prev.zones ?? {});

                content[index] = {
                    ...block,
                    props: {
                        ...props,
                        headers: result.headers,
                        rows: result.rows,
                    },
                };

                return {
                    content,
                    zones: result.zones as typeof prev.zones,
                };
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
        <div className="flex items-start gap-2" dir="rtl">
            {editing ? (
                <div className="flex shrink-0 flex-col gap-3 pt-10" role="toolbar" aria-label="עריכת טבלה">
                    {Array.from({ length: cols }, (_, index) => (
                        <AxisActions
                            key={`col-${index}`}
                            beforeLabel={`עמודה לפני ${index + 1}`}
                            afterLabel={`עמודה אחרי ${index + 1}`}
                            deleteLabel={`מחיקת עמודה ${index + 1}`}
                            onBefore={() => insertCol(index)}
                            onAfter={() => insertCol(index + 1)}
                            onDelete={() => deleteCol(index)}
                            canInsert={cols < MAX_COLS}
                            canDelete={cols > 1}
                        />
                    ))}
                    {rows.slice(0, MAX_ROWS).map((_, rowIndex) => (
                        <AxisActions
                            key={`row-${rowIndex}`}
                            beforeLabel={`שורה לפני ${rowIndex + 1}`}
                            afterLabel={`שורה אחרי ${rowIndex + 1}`}
                            deleteLabel={`מחיקת שורה ${rowIndex + 1}`}
                            onBefore={() => insertRow(rowIndex)}
                            onAfter={() => insertRow(rowIndex + 1)}
                            onDelete={() => deleteRow(rowIndex)}
                            canInsert={rows.length < MAX_ROWS}
                            canDelete={rows.length > 1}
                        />
                    ))}
                </div>
            ) : null}

            <div className="min-w-0 flex-1 overflow-x-auto">
                <table
                    className={`w-full border-collapse text-sabo-black ${TEXT_SIZE_CLASS[style.textSize]} ${
                        style.textAlign === 'center' ? 'text-center' : 'text-start'
                    } ${style.textWeight === 'bold' ? 'font-bold' : 'font-normal'}`}
                >
                    {caption && caption.trim() !== '' ? (
                        <caption className="mb-2 text-start text-sm font-medium text-sabo-black">
                            {caption.trim()}
                        </caption>
                    ) : null}
                    <thead>
                        <tr
                            className={`${style.borders ? 'border-b border-sabo-border' : ''} ${
                                style.headerFill ? 'bg-sabo-surface-muted' : ''
                            }`}
                        >
                            {Array.from({ length: cols }, (_, index) => (
                                <th key={index} scope="col" className="px-3 py-2 text-sm font-bold">
                                    {cellText(headers[index]?.text)}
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
