'use client';

import type { FC } from 'react';
import { motion } from 'motion/react';
import { useBlockMotion } from '../motion';
import { safeHref } from '../safe-href';
import type { CtaProps } from '../types';

export const CtaBlock: FC<CtaProps> = ({
    label,
    href,
    variant = 'primary',
    editing = false,
}) => {
    const { reveal, transition, reduced } = useBlockMotion();
    const safe = safeHref(href, 'link');
    const classes =
        variant === 'secondary'
            ? 'border border-sabo-black bg-transparent text-sabo-black hover:bg-sabo-black hover:text-white'
            : 'bg-sabo-red text-white hover:brightness-110';

    if (!safe && !editing) {
        return <></>;
    }

    return (
        <motion.div
            {...reveal}
            transition={transition}
            className="flex justify-center px-4 py-8 md:px-8"
        >
            <motion.a
                // No href while editing so a click selects the text instead of navigating.
                href={editing ? undefined : safe}
                className={`inline-flex items-center justify-center rounded-full px-8 py-3 text-lg font-semibold transition ${classes}`}
                whileHover={reduced ? undefined : { scale: 1.03 }}
                whileTap={reduced ? undefined : { scale: 0.98 }}
            >
                {label}
            </motion.a>
        </motion.div>
    );
};
