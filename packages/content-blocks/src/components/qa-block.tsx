'use client';

import type { FC } from 'react';
import { AnimatePresence, motion } from 'motion/react';
import { useState } from 'react';
import { useBlockMotion } from '../motion';
import type { QaProps } from '../types';

export const QaBlock: FC<QaProps> = ({ items }) => {
    const { reveal, transition, reduced } = useBlockMotion();
    const [open, setOpen] = useState<number | null>(0);

    return (
        <motion.div
            {...reveal}
            transition={transition}
            className="space-y-3 px-4 py-6 md:px-8"
        >
            {items.map((item, index) => {
                const isOpen = open === index;

                return (
                    <div
                        key={`${item.question}-${index}`}
                        className="overflow-hidden rounded-xl border border-sabo-border bg-white"
                    >
                        <button
                            type="button"
                            className="text-sabo-black flex w-full items-center justify-between gap-4 px-4 py-4 text-right text-lg font-medium"
                            aria-expanded={isOpen}
                            onClick={() => setOpen(isOpen ? null : index)}
                        >
                            <span>{item.question}</span>
                            <span aria-hidden>{isOpen ? '−' : '+'}</span>
                        </button>
                        <AnimatePresence initial={false}>
                            {isOpen ? (
                                <motion.div
                                    initial={
                                        reduced
                                            ? false
                                            : { height: 0, opacity: 0 }
                                    }
                                    animate={{ height: 'auto', opacity: 1 }}
                                    exit={
                                        reduced
                                            ? undefined
                                            : { height: 0, opacity: 0 }
                                    }
                                    transition={{
                                        duration: reduced ? 0 : 0.28,
                                    }}
                                    className="overflow-hidden"
                                >
                                    <p className="text-sabo-gray border-t border-sabo-border px-4 py-4">
                                        {item.answer}
                                    </p>
                                </motion.div>
                            ) : null}
                        </AnimatePresence>
                    </div>
                );
            })}
        </motion.div>
    );
};
