import { afterEach, describe, expect, it } from "vitest";
import { loadSeo } from "./load-seo";

describe("loadSeo", () => {
    afterEach(() => {
        delete process.env.PLATFORM_API_URL;
    });

    it("does not call the domain and falls back when the API URL is unset", async () => {
        delete process.env.PLATFORM_API_URL;
        await expect(loadSeo("home")).resolves.toEqual({ title: "home", description: "home" });
    });

    it("falls back when the API returns PROVIDER_FAILED", async () => {
        process.env.PLATFORM_API_URL = "https://example.test";
        const originalFetch = globalThis.fetch;
        globalThis.fetch = (async () =>
            new Response(
                JSON.stringify({
                    status: false,
                    service: 1001,
                    data: null,
                    errors: [{ code: "PROVIDER_FAILED", message: "missing" }],
                }),
                { status: 200 },
            )) as typeof fetch;

        try {
            await expect(loadSeo("home")).resolves.toEqual({ title: "home", description: "home" });
        } finally {
            globalThis.fetch = originalFetch;
        }
    });
});
