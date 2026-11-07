import { readFileSync } from "node:fs";
import { join } from "node:path";
import { describe, expect, it } from "vitest";
import { headDocumentSchema, headToMetadata } from "./head";

const fixture = JSON.parse(
    readFileSync(join(__dirname, "head.fixture.json"), "utf8"),
) as unknown;

describe("head adapter", () => {
    it("parses the shared laravel/head fixture", () => {
        const parsed = headDocumentSchema.safeParse(fixture);

        expect(parsed.success).toBe(true);
        if (!parsed.success) {
            return;
        }

        expect(parsed.data.title).toBe("דף הבית | Sabo");
        expect(parsed.data.schemas?.[0]?.["@type"]).toBe("Organization");
    });

    it("maps the fixture to Next Metadata", () => {
        const head = headDocumentSchema.parse(fixture);
        const metadata = headToMetadata(head);

        expect(metadata.title).toBe("דף הבית | Sabo");
        expect(metadata.description).toBe("משלוחים חכמים לעסקים ושליחים");
        expect(metadata.keywords).toBe("sabo,משלוחים");
        expect(metadata.alternates).toEqual({ canonical: "https://sabo.example/he" });
        expect(metadata.openGraph?.siteName).toBe("Sabo");
        expect(metadata.openGraph?.locale).toBe("he_IL");
        expect(metadata.openGraph?.images).toEqual(["https://cdn.example/og.jpg"]);
        expect(metadata.twitter).toMatchObject({
            card: "summary_large_image",
            site: "@sabo",
        });
    });

    it("treats robots none as noindex nofollow", () => {
        expect(headToMetadata({ title: "x", robots: "none" }).robots).toEqual({
            index: false,
            follow: false,
        });
    });
});
