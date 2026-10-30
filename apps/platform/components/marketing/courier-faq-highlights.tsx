'use client';

import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { useEffect, useState } from 'react';
import { t } from '@/lib/i18n/he';

import { FaqStripeMark } from '@/components/marketing/marketing-faq';
import { cn } from '@/lib/utils';
import type { MarketingFaqItem } from '@/types/marketing';

/** Figma 220:113 shows four question pills. */
export const HIGHLIGHT_COUNT = 4;

/** A clicked question goes back to the default card after one minute, with no visible timer. */
export const HIGHLIGHT_REVERT_MS = 60_000;

/** Keep at most four pills from the API (already padded server-side when empty). */
export function highlightsForBoard(
    items: MarketingFaqItem[],
): MarketingFaqItem[] {
    return items.slice(0, HIGHLIGHT_COUNT);
}

type Selection = { id: number; token: number };

export function CourierFaqHighlights({ items }: { items: MarketingFaqItem[] }) {
    
    const reduceMotion = useReducedMotion();
    const board = highlightsForBoard(items);
    const [selection, setSelection] = useState<Selection | null>(null);
    const selected = board.find((item) => item.id === selection?.id) ?? null;

    useEffect(() => {
        if (!selection) {
            return;
        }

        // The token changes on every click, so re-clicking restarts the minute.
        const timer = window.setTimeout(
            () => setSelection(null),
            HIGHLIGHT_REVERT_MS,
        );

        return () => window.clearTimeout(timer);
    }, [selection]);

    return (
        <section
            id="faq"
            className="bg-white px-4 py-12 md:px-8 md:py-16"
            aria-label={t('marketing.faq.heading')}
        >
            <div className="mx-auto w-full max-w-[1438px]">
                <div className="rounded-[28px] bg-sabo-dark px-4 py-10 text-white sm:rounded-sabo-panel sm:px-8 sm:py-12 md:px-12 md:py-14">
                    <h2 className="text-center font-marketing text-[clamp(1.75rem,6vw,5rem)] leading-[1.05] font-extrabold whitespace-pre-line">
                        {t('marketing.faq.heading')}
                    </h2>

                    {/*
                      lg+: 2-col RTL grid — pills col 1 (visual right), card col 2 (visual left).
                      The illustration pops out above the card, so the card gets top room.
                    */}
                    <div className="mt-8 flex flex-col gap-8 lg:mt-12 lg:grid lg:grid-cols-2 lg:items-end lg:gap-10">
                        <div className="mt-[min(125px,30vw)] w-full min-w-0 lg:col-start-2 lg:row-start-1">
                            {/* Fade the old card out, then the new one in. */}
                            <AnimatePresence mode="wait">
                                <motion.article
                                    key={selected?.id ?? 'default'}
                                    initial={reduceMotion ? false : { opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    exit={reduceMotion ? undefined : { opacity: 0 }}
                                    transition={{ duration: reduceMotion ? 0 : 0.2 }}
                                    className="relative flex min-h-[340px] flex-col justify-end rounded-sabo-card bg-white px-5 pb-7 text-sabo-black shadow-sabo-card sm:px-10 sm:pb-9 lg:min-h-[500px]"
                                >
                                    <img
                                        src={
                                            selected?.image_url ||
                                            '/images/marketing/courier/faq-default.png'
                                        }
                                        alt=""
                                        aria-hidden
                                        className="pointer-events-none absolute inset-x-0 -top-[min(125px,30vw)] mx-auto max-h-[min(432px,70vw)] max-w-[88%] object-contain select-none"
                                    />
                                    {selected ? (
                                        <>
                                            <h3 className="text-xl leading-tight font-bold text-sabo-black md:text-[35px]">
                                                {selected.question}
                                            </h3>
                                            <p className="mt-3 text-base leading-[130%] font-light text-sabo-black md:text-[22px]">
                                                {selected.answer}
                                            </p>
                                        </>
                                    ) : (
                                        <>
                                            <h3 className="text-xl leading-tight font-bold text-sabo-black md:text-[35px]">
                                                {t('marketing.faq.cardHeading')}
                                            </h3>
                                            <p className="mt-3 text-base leading-[150%] font-normal whitespace-pre-line text-sabo-black md:text-lg">
                                                {t('marketing.faq.cardStats')}
                                            </p>
                                            <p className="mt-3 text-sm leading-[150%] font-light text-sabo-gray md:text-base">
                                                {t('marketing.faq.cardNote')}
                                            </p>
                                        </>
                                    )}
                                </motion.article>
                            </AnimatePresence>
                        </div>

                        <div className="flex w-full min-w-0 flex-col gap-5 sm:gap-[35px] lg:col-start-1 lg:row-start-1">
                            {board.map((item) => {
                                const active = item.id === selected?.id;

                                return (
                                    <button
                                        key={item.id}
                                        type="button"
                                        dir="ltr"
                                        aria-pressed={active}
                                        onClick={() =>
                                            setSelection((current) => ({
                                                id: item.id,
                                                token:
                                                    (current?.token ?? 0) + 1,
                                            }))
                                        }
                                        className={cn(
                                            'grid w-full grid-cols-[auto_minmax(0,1fr)] items-center gap-3 overflow-hidden rounded-sabo-card py-5 pe-5 text-sabo-black shadow-sabo-card transition-colors hover:bg-sabo-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow sm:min-h-[90px] sm:gap-4 sm:py-6 sm:pe-6',
                                            active
                                                ? 'bg-sabo-cream'
                                                : 'bg-white',
                                        )}
                                    >
                                        <FaqStripeMark mirrored={false} />
                                        <span
                                            dir="rtl"
                                            className="min-w-0 text-end font-marketing text-base leading-snug font-bold text-sabo-dark sm:text-lg md:text-[25px]"
                                        >
                                            {item.question}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
