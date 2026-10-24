import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { ServiceCode } from "@sabo/ts-contracts";
import { classifySaveFailure, saveContentDraft } from "../load-content";

const input = { version: 3, content: { root: { props: {} }, content: [] }, revisionKind: "manual" as const };

function reply(status: number, body: unknown) {
    return vi.fn().mockResolvedValue(new Response(JSON.stringify(body), { status }));
}

describe("save draft error mapping", () => {
    beforeEach(() => {
        vi.stubEnv("PLATFORM_API_URL", "http://api.test");
    });
    afterEach(() => {
        vi.unstubAllEnvs();
        vi.unstubAllGlobals();
    });

    it("maps statuses and codes to editor failures", () => {
        expect(classifySaveFailure(409, "CONFLICT_STALE")).toBe("conflict");
        expect(classifySaveFailure(403, "PERMISSION_DENIED")).toBe("expired");
        expect(classifySaveFailure(404, "NOT_FOUND")).toBe("expired");
        expect(classifySaveFailure(422, undefined)).toBe("invalid");
        expect(classifySaveFailure(429, undefined)).toBe("rate_limited");
        expect(classifySaveFailure(500, "INTERNAL")).toBe("error");
        expect(classifySaveFailure(503, "PROVIDER_FAILED")).toBe("error");
    });

    it("returns the new version on success and sends the PUT body", async () => {
        const fetchMock = reply(200, {
            status: true,
            service: ServiceCode.GUEST_CONTENT_PAGE_PREVIEW_SAVE,
            data: { version: 4 },
            errors: [],
        });
        vi.stubGlobal("fetch", fetchMock);

        await expect(saveContentDraft("tok en", input)).resolves.toEqual({ ok: true, version: 4 });

        const [url, init] = fetchMock.mock.calls[0] as [string, RequestInit];
        expect(url).toBe("http://api.test/api/content/preview/tok%20en/draft");
        expect(init.method).toBe("PUT");
        expect(JSON.parse(init.body as string)).toEqual({
            version: 3,
            content: input.content,
            revision_kind: "manual",
        });
    });

    it("reports a stale version as conflict", async () => {
        vi.stubGlobal(
            "fetch",
            reply(409, {
                status: false,
                service: ServiceCode.GUEST_CONTENT_PAGE_PREVIEW_SAVE,
                data: null,
                errors: [{ code: "CONFLICT_STALE", message: "x" }],
            }),
        );

        await expect(saveContentDraft("t", input)).resolves.toEqual({ ok: false, kind: "conflict" });
    });

    it("reports a rejected token as expired and a laravel 429 as rate limited", async () => {
        vi.stubGlobal("fetch", reply(403, { status: false, service: 1105, data: null, errors: [{ code: "PERMISSION_DENIED", message: "x" }] }));
        await expect(saveContentDraft("t", input)).resolves.toEqual({ ok: false, kind: "expired" });

        vi.stubGlobal("fetch", reply(429, { message: "Too Many Attempts." }));
        await expect(saveContentDraft("t", input)).resolves.toEqual({ ok: false, kind: "rate_limited" });
    });

    it("never throws on network or malformed responses", async () => {
        vi.stubGlobal("fetch", vi.fn().mockRejectedValue(new Error("offline")));
        await expect(saveContentDraft("t", input)).resolves.toEqual({ ok: false, kind: "error" });

        vi.stubGlobal("fetch", vi.fn().mockResolvedValue(new Response("<html>", { status: 502 })));
        await expect(saveContentDraft("t", input)).resolves.toEqual({ ok: false, kind: "error" });
    });
});
