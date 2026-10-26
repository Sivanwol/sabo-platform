'use client';

import { useReducedMotion } from 'motion/react';

/** Shared motion presets that respect prefers-reduced-motion. */
export function useBlockMotion() {
    const reduced = useReducedMotion();

    return {
        reduced: Boolean(reduced),
        reveal: reduced
            ? { initial: { opacity: 1, y: 0 }, animate: { opacity: 1, y: 0 } }
            : { initial: { opacity: 0, y: 24 }, animate: { opacity: 1, y: 0 } },
        transition: reduced
            ? { duration: 0 }
            : { duration: 0.45, ease: [0.22, 1, 0.36, 1] as const },
    };
}
