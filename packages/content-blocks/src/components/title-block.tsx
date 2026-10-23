'use client';

import type { FC } from 'react';
import { motion } from 'motion/react';
import { useBlockMotion } from '../motion';
import type { TitleProps } from '../types';

export const TitleBlock: FC<TitleProps> = ({ text, level }) => {
    const { reveal, transition } = useBlockMotion();
    const Tag = level;

    return (
        <motion.div
            {...reveal}
            transition={transition}
            className="px-4 py-6 md:px-8"
        >
            <Tag
                className={
                    level === 'h1'
                        ? 'text-sabo-black text-4xl font-bold tracking-tight md:text-5xl'
                        : level === 'h2'
                          ? 'text-sabo-black text-3xl font-semibold md:text-4xl'
                          : 'text-sabo-black text-2xl font-semibold md:text-3xl'
                }
            >
                {text}
            </Tag>
        </motion.div>
    );
};
