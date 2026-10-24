import type { ReactNode } from 'react';
import type { TableProps } from '../types';

function cellText(value: ReactNode): ReactNode {
    return value ?? '';
}

/** Simple content table. Cells are plain text (or Puck inline-editable nodes while editing). */
export function TableBlock({ headers, rows }: TableProps) {
    const cols = Math.max(headers.length, 1);

    return (
        <div className="overflow-x-auto" dir="rtl">
            <table className="w-full border-collapse text-start text-sabo-black">
                <thead>
                    <tr className="border-b border-sabo-border bg-sabo-surface-muted">
                        {headers.map((header, index) => (
                            <th
                                key={index}
                                scope="col"
                                className="px-3 py-2 text-sm font-bold"
                            >
                                {cellText(header.text)}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, rowIndex) => (
                        <tr key={rowIndex} className="border-b border-sabo-border">
                            {Array.from({ length: cols }, (_, cellIndex) => (
                                <td key={cellIndex} className="px-3 py-2 text-sm align-top">
                                    {cellText(row.cells[cellIndex]?.text)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
