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
});
