import { readFileSync } from "node:fs";
import path from "node:path";
import { describe, expect, it } from "vitest";
import { studioContentBlocksConfig, studioRichTextOptions, studioRichTextTags } from "@sabo/content-blocks/studio-config";

/** Tags the domain sanitizer keeps, read from the PHP source so the two cannot drift. */
function sanitizerAllowlist(): string[] {
    const php = readFileSync(
        path.resolve(__dirname, "../../../domain/app/Domain/Content/ContentRichTextHtml.php"),
        "utf8",
    );
    const block = /ALLOWED_TAGS = \[([\s\S]*?)\];/.exec(php)?.[1] ?? "";

    // Keys and output tags both count: tiptap emits <strong>, the sanitizer also accepts <b>.
    return [...block.matchAll(/'(\w+)'/g)].map((match) => match[1]);
}

describe("studio rich text", () => {
    it("only offers tags the domain sanitizer keeps", () => {
        const allowed = sanitizerAllowlist();

        expect(allowed).toContain("strong");
        expect(studioRichTextTags().filter((tag) => !allowed.includes(tag))).toEqual([]);
    });

    it("disables code, code blocks, strike, rules and alignment", () => {
        for (const key of ["code", "codeBlock", "strike", "horizontalRule", "textAlign"] as const) {
            expect(studioRichTextOptions[key]).toBe(false);
        }
        expect(studioRichTextOptions.heading.levels).toEqual([2, 3]);
    });

    it("rejects an option whose tags are unknown", () => {
        expect(() => studioRichTextTags({ table: {} })).toThrow("table");
    });

    it("swaps only the RichText field to richtext", () => {
        const { RichText, Title } = studioContentBlocksConfig.components;

        expect(RichText.fields?.html).toMatchObject({ type: "richtext" });
        expect(Title.fields?.text).toMatchObject({ type: "text", contentEditable: true });
    });
});
