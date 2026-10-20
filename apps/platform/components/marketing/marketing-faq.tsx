'use client';

import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { useState } from 'react';
import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';
import type { MarketingFaqItem } from '@/types/marketing';

type MarketingFaqProps = {
    faqs: MarketingFaqItem[];
};

/**
 * Figma Group 28 ticks: flat against the pill's physical RIGHT (RTL start).
 * Asset is authored left-flat / right-rounded; mirrored (default) it sits on the right
 * edge, un-mirrored it sits flat against the left edge (courier highlights panel).
 */
export function FaqStripeMark({ mirrored = true }: { mirrored?: boolean }) {
    return (
        <img
            src="/images/marketing/faq-stripe-mark.svg"
            alt=""
            aria-hidden
            className={cn('h-7 w-20 shrink-0', mirrored && '-scale-x-100')}
        />
    );
}

export function MarketingFaq({ faqs }: MarketingFaqProps) {
    
    const reduceMotion = useReducedMotion();
    const [openId, setOpenId] = useState<number | null>(faqs[0]?.id ?? null);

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
                      Mobile: flex-col — card then pills, no overlap.
                      lg+: 2-col RTL grid — pills col 1 (visual right), card col 2 (visual left).
                      Stats / card copy stay inside the white illustration card only.
                    */}
                    <div className="mt-8 flex flex-col gap-8 lg:mt-12 lg:grid lg:grid-cols-2 lg:items-start lg:gap-10">
                        <article className="w-full min-w-0 overflow-hidden rounded-sabo-card bg-white text-sabo-black shadow-sabo-card lg:col-start-2 lg:row-start-1">
                            <img
                                src="/images/marketing/faq-photo.png"
                                alt=""
                                className="mx-auto aspect-[1380/918] h-auto w-full max-w-[690px] object-contain select-none"
                            />
                            <div className="px-5 pb-7 text-center sm:px-10 sm:pb-9">
                                <h3 className="text-xl leading-tight font-bold text-sabo-black md:text-[35px]">
                                    {t('marketing.faq.cardHeading')}
                                </h3>
                                <p className="mt-3 text-base leading-[150%] font-normal whitespace-pre-line text-sabo-black md:text-lg">
                                    {t('marketing.faq.cardStats')}
                                </p>
                                <p className="mt-3 text-sm leading-[150%] font-light text-sabo-gray md:text-base">
                                    {t('marketing.faq.cardNote')}
                                </p>
                            </div>
                        </article>

                        <div className="flex w-full min-w-0 flex-col gap-5 sm:gap-[35px] lg:col-start-1 lg:row-start-1">
                            {faqs.length === 0 ? (
                                <p className="text-center text-white/70 lg:text-start">
                                    {t('marketing.faq.empty')}
                                </p>
                            ) : (
                                faqs.map((faq) => {
                                    const open = openId === faq.id;

                                    return (
                                        <div
                                            key={faq.id}
                                            className={cn(
                                                'overflow-hidden rounded-sabo-card text-sabo-black shadow-sabo-card transition-colors',
                                                open
                                                    ? 'bg-sabo-cream'
                                                    : 'bg-white',
                                            )}
                                        >
                                            {/*
                                              dir=ltr locks stripe on the physical RIGHT
                                              (RTL start next to Hebrew), independent of page dir.
                                            */}
                                            <button
                                                type="button"
                                                className="grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-3 py-5 ps-5 sm:min-h-[90px] sm:gap-4 sm:py-6 sm:ps-6"
                                                dir="ltr"
                                                onClick={() =>
                                                    setOpenId(
                                                        open ? null : faq.id,
                                                    )
                                                }
                                                aria-expanded={open}
                                                aria-controls={`marketing-faq-${faq.id}`}
                                            >
                                                <span
                                                    className="min-w-0 text-end font-marketing text-base leading-snug font-bold text-sabo-dark sm:text-lg md:text-[25px]"
                                                    dir="rtl"
                                                >
                                                    {faq.question}
                                                </span>
                                                <FaqStripeMark />
                                            </button>
                                            <AnimatePresence initial={false}>
                                                {open ? (
                                                    <motion.div
                                                        id={`marketing-faq-${faq.id}`}
                                                        key="answer"
                                                        initial={
                                                            reduceMotion
                                                                ? false
                                                                : {
                                                                      height: 0,
                                                                      opacity: 0,
                                                                  }
                                                        }
                                                        animate={{
                                                            height: 'auto',
                                                            opacity: 1,
                                                        }}
                                                        exit={
                                                            reduceMotion
                                                                ? undefined
                                                                : {
                                                                      height: 0,
                                                                      opacity: 0,
                                                                  }
                                                        }
                                                        transition={{
                                                            duration:
                                                                reduceMotion
                                                                    ? 0
                                                                    : 0.28,
                                                        }}
                                                        className="overflow-hidden"
                                                    >
                                                        {/*
                                                          Same LTR grid as the question row so the
                                                          answer lines up under the text, not the stripe.
                                                        */}
                                                        <div
                                                            className="grid grid-cols-[minmax(0,1fr)_auto] gap-3 px-0 pb-5 sm:gap-4 sm:pb-6"
                                                            dir="ltr"
                                                        >
                                                            <p
                                                                className="ps-5 text-end text-sm leading-[140%] font-light text-sabo-gray sm:ps-6 sm:text-base"
                                                                dir="rtl"
                                                            >
                                                                {faq.answer}
                                                            </p>
                                                            <span
                                                                className="w-20 shrink-0"
                                                                aria-hidden
                                                            />
                                                        </div>
                                                    </motion.div>
                                                ) : null}
                                            </AnimatePresence>
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
