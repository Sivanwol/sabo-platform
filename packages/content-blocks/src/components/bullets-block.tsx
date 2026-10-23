'use client';

import type { FC } from 'react';
import { motion } from 'motion/react';
import { useBlockMotion } from '../motion';
import type { BulletsProps } from '../types';

export const BulletsBlock: FC<BulletsProps> = ({ items }) => {
    const { reveal, transition, reduced } = useBlockMotion();

    return (
        <motion.ul
            {...reveal}
            transition={transition}
            className="space-y-3 px-4 py-6 md:px-8"
        >
            {items.map((item, index) => (
                <motion.li
                    key={`${item.text}-${index}`}
                    initial={reduced ? false : { opacity: 0, x: 12 }}
                    animate={{ opacity: 1, x: 0 }}
                    transition={
                        reduced
                            ? { duration: 0 }
                            : { delay: index * 0.06, duration: 0.35 }
                    }
                    className="text-sabo-black flex items-start gap-3 text-lg"
                >
                    <span
                        className="mt-2 h-2 w-2 shrink-0 rounded-full bg-sabo-red"
                        aria-hidden
                    />
                    <span>{item.text}</span>
                </motion.li>
            ))}
        </motion.ul>
    );
};
