import { describe, expect, it } from "vitest";
import { HOW_IT_WORKS_STEP_KEYS, howItWorksStepKeyAt } from "./how-it-works-steps";

describe("how-it-works-steps", () => {
    it("maps the three cards to register, offers, earn", () => {
        expect(HOW_IT_WORKS_STEP_KEYS).toEqual(["register", "offers", "earn"]);
        expect(howItWorksStepKeyAt(0)).toBe("register");
        expect(howItWorksStepKeyAt(1)).toBe("offers");
        expect(howItWorksStepKeyAt(2)).toBe("earn");
        expect(howItWorksStepKeyAt(3)).toBeNull();
    });
});
