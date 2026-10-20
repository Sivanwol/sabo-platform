import { describe, expect, it } from "vitest";
import { nextOpenFaqId } from "@/components/marketing/marketing-questions";

describe("nextOpenFaqId", () => {
    it("opens a closed id", () => {
        expect(nextOpenFaqId(null, 3)).toBe(3);
    });

    it("closes the open id", () => {
        expect(nextOpenFaqId(3, 3)).toBeNull();
    });

    it("switches open id", () => {
        expect(nextOpenFaqId(2, 5)).toBe(5);
    });
});
