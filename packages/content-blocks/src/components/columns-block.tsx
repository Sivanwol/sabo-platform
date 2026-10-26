import type { ReactNode } from 'react';
import type { ColumnsProps } from '../types';

const COL_CLASS: Record<ColumnsProps['columns'], string> = {
    '2': 'md:grid-cols-2',
    '3': 'md:grid-cols-3',
};

/**
 * Layout block: two or three drop zones side by side. Nested blocks live in Puck zones.
 */
export function ColumnsBlock({ columns, left, center, right }: ColumnsProps) {
    const cells: ReactNode[] =
        columns === '3' ? [left, center, right] : [left, right];

    return (
        <div
            className={`grid grid-cols-1 gap-6 ${COL_CLASS[columns]}`}
            data-columns={columns}
        >
            {cells.map((cell, index) => (
                <div key={index} className="min-w-0 space-y-4">
                    {cell}
                </div>
            ))}
        </div>
    );
}
