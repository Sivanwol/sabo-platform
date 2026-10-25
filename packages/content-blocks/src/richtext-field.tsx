import type { ReactNode } from 'react';
import { RichTextMenu } from '@puckeditor/core';
import type { RichtextField } from '@puckeditor/core';
import { studioRichTextOptions } from './richtext-options';

type MenuProps = {
    children: ReactNode;
};

/**
 * Floating selection bar: headings, lists, emphasis, quote. Side field menu is empty
 * so formatting is not a sidebar chore.
 */
function InlineMenu({ children }: MenuProps) {
    return (
        <RichTextMenu>
            <RichTextMenu.Group>
                <RichTextMenu.HeadingSelect />
                <RichTextMenu.ListSelect />
            </RichTextMenu.Group>
            <RichTextMenu.Group>
                <RichTextMenu.Bold />
                <RichTextMenu.Italic />
                <RichTextMenu.Underline />
                <RichTextMenu.Blockquote />
            </RichTextMenu.Group>
            {children}
        </RichTextMenu>
    );
}

function EmptyMenu() {
    return null;
}

/** Shared richtext field for RichText body and QA answers (backoffice + live editor). */
export function richTextField(label: string): RichtextField {
    return {
        type: 'richtext',
        label,
        contentEditable: true,
        options: studioRichTextOptions,
        renderInlineMenu: (props) => <InlineMenu>{props.children}</InlineMenu>,
        renderMenu: () => <EmptyMenu />,
    };
}
