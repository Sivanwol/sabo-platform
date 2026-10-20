import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import {
    clearOfferIdleTimer,
    OFFER_IDLE_MS,
    restartOfferIdleTimer,
} from "./offer-idle";

describe("offer idle timer", () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it("fires after one minute and restarts clear the previous timer", () => {
        const onIdle = vi.fn();
        const first = restartOfferIdleTimer(null, onIdle);
        const second = restartOfferIdleTimer(first, onIdle);

        vi.advanceTimersByTime(OFFER_IDLE_MS - 1);
        expect(onIdle).not.toHaveBeenCalled();

        vi.advanceTimersByTime(1);
        expect(onIdle).toHaveBeenCalledTimes(1);

        clearOfferIdleTimer(second);
    });
});
