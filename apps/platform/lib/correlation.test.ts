import { describe, expect, it } from "vitest";
import { correlationHeaders } from "./correlation";

describe("correlationHeaders", () => {
    it("reuses an incoming correlation id", () => {
        const headers = new Headers({ "x-correlation-id": "trail-1" });

        expect(correlationHeaders(headers)["X-Correlation-ID"]).toBe("trail-1");
    });

    it("generates an id when none is present", () => {
        const id = correlationHeaders()["X-Correlation-ID"];

        expect(id.length).toBeGreaterThan(8);
    });
});
