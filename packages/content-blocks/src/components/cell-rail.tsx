'use client';

import type { ReactNode } from 'react';
import { HiOutlinePlus, HiOutlineTrash } from 'react-icons/hi2';

type IconButtonProps = {
    label: string;
    onClick: () => void;
    disabled?: boolean;
    children: ReactNode;
};

function IconButton({ label, onClick, disabled, children }: IconButtonProps) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            disabled={disabled}
            onClick={onClick}
            className="inline-flex size-7 items-center justify-center rounded border border-sabo-border bg-white text-sabo-black disabled:opacity-40"
        >
            {children}
        </button>
    );
}

type AxisActionsProps = {
    beforeLabel: string;
    afterLabel: string;
    deleteLabel: string;
    onBefore: () => void;
    onAfter: () => void;
    onDelete: () => void;
    canInsert: boolean;
    canDelete: boolean;
};

/** Insert before / after / delete for one row or column. */
export function AxisActions({
    beforeLabel,
    afterLabel,
    deleteLabel,
    onBefore,
    onAfter,
    onDelete,
    canInsert,
    canDelete,
}: AxisActionsProps) {
    return (
        <div className="flex flex-col gap-1">
            <IconButton label={beforeLabel} onClick={onBefore} disabled={!canInsert}>
                <HiOutlinePlus className="size-4" aria-hidden />
            </IconButton>
            <IconButton label={afterLabel} onClick={onAfter} disabled={!canInsert}>
                <HiOutlinePlus className="size-4 rotate-90" aria-hidden />
            </IconButton>
            <IconButton label={deleteLabel} onClick={onDelete} disabled={!canDelete}>
                <HiOutlineTrash className="size-4" aria-hidden />
            </IconButton>
        </div>
    );
}
