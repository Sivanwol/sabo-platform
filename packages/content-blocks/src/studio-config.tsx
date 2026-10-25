import type { Config } from '@puckeditor/core';
import { contentBlocksConfig, type ContentBlocks } from './config';
import { richTextField } from './richtext-field';

export { studioRichTextOptions, studioRichTextTags } from './richtext-options';

/**
 * Config for the Next.js live editor. Same blocks as the public/backoffice config;
 * RichText and QA answers already use richtext + floating menu there.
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
    },
};
