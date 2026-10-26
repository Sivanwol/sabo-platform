import type { RichtextField } from '@puckeditor/core';

type Options = NonNullable<RichtextField['options']>;

/**
 * Live editor rich text: only what `ContentRichTextHtml` (apps/domain) keeps.
 * Anything else would be stripped on save, so the toolbar must not offer it.
 */
export const studioRichTextOptions = {
    heading: { levels: [2, 3] },
    bold: {},
    italic: {},
    underline: {},
    // Select text, then press the link control and enter a URL (https, /, #, mailto, tel).
    link: {
        openOnClick: false,
        autolink: true,
        linkOnPaste: true,
        HTMLAttributes: { rel: 'noopener noreferrer nofollow' },
    },
    bulletList: {},
    orderedList: {},
    listItem: {},
    blockquote: {},
    paragraph: {},
    hardBreak: {},
    code: false,
    codeBlock: false,
    strike: false,
    horizontalRule: false,
    textAlign: false,
} satisfies Partial<Options>;

/** Public / RSC-safe richtext field — no editor chrome (RichTextMenu is client-only). */
export function guestRichTextField(label: string): RichtextField {
    return {
        type: 'richtext',
        label,
        contentEditable: true,
        options: studioRichTextOptions,
    };
}

/** HTML tags tiptap emits for each enabled option. The domain allowlist must cover all of them. */
const tagsByOption: Record<string, string[]> = {
    heading: ['h2', 'h3'],
    bold: ['strong'],
    italic: ['em'],
    underline: ['u'],
    link: ['a'],
    bulletList: ['ul'],
    orderedList: ['ol'],
    listItem: ['li'],
    blockquote: ['blockquote'],
    paragraph: ['p'],
    hardBreak: ['br'],
};

/** Tags the studio toolbar can produce. An option with no known tags throws, so new options cannot slip in. */
export function studioRichTextTags(
    options: Record<string, unknown> = studioRichTextOptions,
): string[] {
    return Object.entries(options)
        .filter(([, value]) => value !== false)
        .flatMap(([key]) => {
            const tags = tagsByOption[key];
            if (!tags) {
                throw new Error(`Unmapped rich text option: ${key}`);
            }

            return tags;
        });
}
