import { describe, expect, it } from "vitest";
import { isRevalidateAuthorized } from "./revalidate-auth";

describe("revalidate auth", () => {
    it("rejects when secret is missing", () => {
        expect(isRevalidateAuthorized("Bearer x", null, undefined)).toBe(false);
    });

    it("accepts bearer token", () => {
        expect(isRevalidateAuthorized("Bearer secret", null, "secret")).toBe(true);
    });

    it("accepts x-revalidate-token header", () => {
        expect(isRevalidateAuthorized(null, "secret", "secret")).toBe(true);
    });

    it("rejects wrong token", () => {
        expect(isRevalidateAuthorized("Bearer nope", null, "secret")).toBe(false);
    });
});
