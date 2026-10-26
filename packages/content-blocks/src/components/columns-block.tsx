import type { ComponentType, ReactNode } from 'react';
import type { ColumnsProps } from '../types';

const COL_CLASS: Record<ColumnsProps['columns'], string> = {
    '2': 'md:grid-cols-2',
    '3': 'md:grid-cols-3',
};

type Slot = ComponentType<Record<string, unknown>> | ReactNode;

function renderSlot(slot: Slot): ReactNode {
    if (slot == null || slot === false) {
        return null;
    }
    // Puck slot fields are components (`<Left />`), not React nodes (`{left}`).
    if (typeof slot === 'function') {
        const Slot = slot as ComponentType<Record<string, unknown>>;

        return <Slot />;
    }

    return slot;
}

/**
 * Layout block: two or three Puck slots side by side.
 * Slots must be rendered as components — `{left}` passes a function into the tree and
 * blows up under Next RSC when this module is also pulled into the client editor bundle.
 */
export function ColumnsBlock({ columns, left, center, right }: ColumnsProps) {
    const cells: Slot[] = columns === '3' ? [left, center, right] : [left, right];

    return (
        <div
            className={`grid grid-cols-1 gap-6 ${COL_CLASS[columns]}`}
            data-columns={columns}
        >
            {cells.map((cell, index) => (
                <div key={index} className="min-w-0 space-y-4">
                    {renderSlot(cell)}
                </div>
            ))}
        </div>
    );
}
