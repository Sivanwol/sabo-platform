"use client";

import { MotionConfig } from "motion/react";
import type { ReactNode } from "react";

/** Respects the user reduced-motion setting for every animation. */
export function MotionRoot({ children }: { children: ReactNode }) {
    return <MotionConfig reducedMotion="user">{children}</MotionConfig>;
}
