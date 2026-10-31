import { describe, expect, it } from "vitest";
import { roleBadgeKey } from "./auth-api";

describe("roleBadgeKey", () => {
    it("maps known user types", () => {
        expect(roleBadgeKey({ user_type: "shaliach", unlimited_access: false })).toBe(
            "auth.roleBadgeShaliach",
        );
        expect(roleBadgeKey({ user_type: "business", unlimited_access: false })).toBe(
            "auth.roleBadgeBusiness",
        );
        expect(roleBadgeKey({ user_type: "private_person", unlimited_access: true })).toBe(
            "auth.roleBadgePrivate",
        );
        expect(roleBadgeKey({ user_type: "", unlimited_access: false })).toBe(
            "auth.roleBadgeUnknown",
        );
    });
});
