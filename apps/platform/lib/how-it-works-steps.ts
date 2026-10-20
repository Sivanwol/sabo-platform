import type { MarketingHowItWorksStepKey } from "@/types/marketing";

/** Figma RTL card order: right = register, middle = offers, left = earn. */
export const HOW_IT_WORKS_STEP_KEYS = [
    "register",
    "offers",
    "earn",
] as const satisfies readonly MarketingHowItWorksStepKey[];

export function howItWorksStepKeyAt(index: number): MarketingHowItWorksStepKey | null {
    return HOW_IT_WORKS_STEP_KEYS[index] ?? null;
}
