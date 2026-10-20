export const OFFER_IDLE_MS = 60_000;

/** Clears and restarts a 60s idle timer; returns the new timer id. */
export function restartOfferIdleTimer(
    previous: ReturnType<typeof setTimeout> | null,
    onIdle: () => void,
    ms: number = OFFER_IDLE_MS,
): ReturnType<typeof setTimeout> {
    if (previous !== null) {
        clearTimeout(previous);
    }

    return setTimeout(onIdle, ms);
}

export function clearOfferIdleTimer(
    timer: ReturnType<typeof setTimeout> | null,
): null {
    if (timer !== null) {
        clearTimeout(timer);
    }

    return null;
}
