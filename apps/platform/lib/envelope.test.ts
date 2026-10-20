import { describe, expect, it } from "vitest";
import { ServiceCode } from "@sabo/ts-contracts";
import { readEnvelope } from "./envelope";

describe("envelope", () => {
    it("returns data only for the expected service code", () => {
        const data = readEnvelope(
            { status: true, service: ServiceCode.GUEST_SEO_PAGE_SHOW, data: { title: "Sabo" }, errors: [] },
            ServiceCode.GUEST_SEO_PAGE_SHOW,
        );
        expect(data.title).toBe("Sabo");
    });
});
