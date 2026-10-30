/** Shared portrait fallback when a courier image 404s (cache / split deploy). */
export const MARKETING_PORTRAIT_FALLBACK =
    '/images/marketing/courier-portrait.jpg';

export function marketingPortraitFallback(
    event: { currentTarget: HTMLImageElement },
): void {
    const img = event.currentTarget;
    if (img.dataset.fallbackApplied === '1') {
        return;
    }
    img.dataset.fallbackApplied = '1';
    img.src = MARKETING_PORTRAIT_FALLBACK;
}
