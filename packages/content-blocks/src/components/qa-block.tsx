'use client';

import type { FC, ReactNode } from 'react';
import { AnimatePresence, motion } from 'motion/react';
import { useState } from 'react';
import { useBlockMotion } from '../motion';
import type { QaProps } from '../types';

function Answer({ value }: { value: ReactNode }) {
    if (typeof value === 'string') {
        return (
            <div
                className="text-sabo-gray border-t border-sabo-border px-4 py-4 [&_a]:underline [&_ol]:list-decimal [&_ol]:ps-6 [&_p]:my-2 [&_ul]:list-disc [&_ul]:ps-6"
                dangerouslySetInnerHTML={{ __html: value }}
            />
        );
    }

    return <div className="text-sabo-gray border-t border-sabo-border px-4 py-4">{value}</div>;
}

export const QaBlock: FC<QaProps> = ({ items, editing = false }) => {
    const { reveal, transition, reduced } = useBlockMotion();
    const [open, setOpen] = useState<number | null>(0);

    return (
        <motion.div
            {...reveal}
            transition={transition}
            className="space-y-3 px-4 py-6 md:px-8"
        >
            {items.map((item, index) => {
                const isOpen = editing || open === index;
                const Head = editing ? 'div' : 'button';

                return (
                    <div
                        key={index}
                        className="overflow-hidden rounded-xl border border-sabo-border bg-white"
                    >
                        <Head
                            {...(editing ? {} : { type: 'button' as const })}
                            className="text-sabo-black flex w-full items-center justify-between gap-4 px-4 py-4 text-right text-lg font-medium"
                            aria-expanded={editing ? undefined : isOpen}
                            onClick={editing ? undefined : () => setOpen(isOpen ? null : index)}
                        >
                            <span>{item.question}</span>
                            <span aria-hidden>{isOpen ? '−' : '+'}</span>
                        </Head>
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
                                    <Answer value={item.answer} />
                                </motion.div>
                            ) : null}
                        </AnimatePresence>
                    </div>
                );
            })}
        </motion.div>
    );
};
