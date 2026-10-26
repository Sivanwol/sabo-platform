'use client';

import type { FC } from 'react';
import { motion } from 'motion/react';
import { useBlockMotion } from '../motion';
import type { RichTextProps } from '../types';

export const RichTextBlock: FC<RichTextProps> = ({ html }) => {
    const { reveal, transition } = useBlockMotion();

    return (
        <motion.div
            {...reveal}
            transition={transition}
            className="text-sabo-black max-w-none px-4 py-4 text-lg leading-8 md:px-8 [&_a]:underline [&_blockquote]:border-s-4 [&_blockquote]:ps-4 [&_h2]:mt-6 [&_h2]:text-2xl [&_h2]:font-semibold [&_h3]:mt-4 [&_h3]:text-xl [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:ps-6 [&_p]:my-3 [&_ul]:list-disc [&_ul]:ps-6"
            {...(typeof html === 'string'
                ? { dangerouslySetInnerHTML: { __html: html } }
                : { children: html })}
        />
    );
};
