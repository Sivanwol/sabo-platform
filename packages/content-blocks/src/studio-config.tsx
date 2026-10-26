import type { Config } from '@puckeditor/core';
import { contentBlocksConfig, type ContentBlocks } from './config';
import { richTextField } from './richtext-field';

export { studioRichTextOptions, studioRichTextTags } from './richtext-options';

/**
 * Config for the Next.js live editor. Same blocks as the public/backoffice config;
 * RichText gets the floating RichTextMenu here (client-only export).
 */
export const studioContentBlocksConfig: Config<ContentBlocks> = {
    ...contentBlocksConfig,
    components: {
        ...contentBlocksConfig.components,
        RichText: {
            ...contentBlocksConfig.components.RichText,
            fields: {
                html: richTextField('תוכן'),
            },
        },
        QA: {
            ...contentBlocksConfig.components.QA,
            fields: {
                items: {
                    type: 'array',
                    label: 'שאלות',
                    arrayFields: {
                        question: {
                            type: 'text',
                            label: 'שאלה',
                            contentEditable: true,
                        },
                        answer: richTextField('תשובה'),
                    },
                    defaultItemProps: {
                        question: 'שאלה לדוגמה?',
                        answer: '<p>תשובה לדוגמה.</p>',
                    },
                    max: 10,
                },
            },
        },
    },
};
