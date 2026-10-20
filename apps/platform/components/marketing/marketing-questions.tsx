'use client';

import { useReducedMotion } from 'motion/react';
import { useState } from 'react';
import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';
import type { MarketingFaqItem } from '@/types/marketing';

type MarketingQuestionsProps = {
    faqs: MarketingFaqItem[];
};

/** Yellow board always shows a filled 2×3 grid. */
export const QUESTIONS_BOARD_COUNT = 6;

/**
 * Single-open FAQ accordion toggle.
 * Opening one id closes any other; clicking the open id closes it (null).
 * Never returns a Set or multi-id state — callers must store only this value.
 */
export function nextOpenFaqId(
    current: number | null,
    clicked: number,
): number | null {
    return current === clicked ? null : clicked;
}

/** Keep at most six FAQs from the API (courier page pads server-side when empty). */
export function questionsForBoard(
    faqs: MarketingFaqItem[],
): MarketingFaqItem[] {
    return faqs.slice(0, QUESTIONS_BOARD_COUNT);
}

function QuestionsChevron({ open }: { open: boolean }) {
    return (
        <img
            src="/images/marketing/questions-chevron-down.svg"
            alt=""
            aria-hidden
            className={cn(
                'mt-1 h-[11px] w-[29px] shrink-0 transition-transform duration-300',
                open && 'rotate-180',
            )}
        />
    );
}

export function MarketingQuestions({ faqs }: MarketingQuestionsProps) {
    
    const reduceMotion = useReducedMotion();
    const items = questionsForBoard(faqs);
    const [openId, setOpenId] = useState<number | null>(items[0]?.id ?? null);

    return (
        <section
            id="questions"
            className="bg-sabo-surface px-4 py-16 md:px-8 md:py-24"
            aria-label={t('marketing.nav.faq')}
        >
            <div className="relative mx-auto w-full max-w-[1276px]">
                {/*
                  Figma Rectangle 103: yellow rounded board.
                  Accents (Group 92 / 90) are horizontal capsule bars on L/R
                  edges — authored at 0° in the SVG (no CSS rotate/skew).
                */}
                <div className="relative overflow-hidden rounded-sabo-panel bg-sabo-yellow px-4 py-10 sm:px-8 sm:py-12 md:px-12 md:py-14">
                    <img
                        src="/images/marketing/questions-accent-start.svg"
                        alt=""
                        aria-hidden
                        width={168}
                        height={320}
                        className="pointer-events-none absolute top-[10%] left-0 z-0 h-auto w-[min(22vw,140px)] -translate-x-[18%] select-none"
                    />
                    <img
                        src="/images/marketing/questions-accent-end.svg"
                        alt=""
                        aria-hidden
                        width={168}
                        height={320}
                        className="pointer-events-none absolute top-[10%] right-0 z-0 h-auto w-[min(22vw,140px)] translate-x-[18%] select-none"
                    />

                    <h2 className="relative z-10 text-center font-marketing text-[clamp(2rem,5vw,5rem)] leading-none font-extrabold text-sabo-dark">
                        {t('marketing.nav.faq')}
                    </h2>

                    <div className="relative z-10 mt-10 grid items-start gap-5 md:grid-cols-2">
                        {items.map((faq) => {
                            const open = openId === faq.id;

                            return (
                                <div
                                    key={faq.id}
                                    className="rounded-sabo-card bg-white px-5 py-8 text-end shadow-sabo-card-soft sm:px-8"
                                >
                                    <button
                                        type="button"
                                        className="flex w-full items-start gap-4 text-end"
                                        onClick={() =>
                                            setOpenId((current) =>
                                                nextOpenFaqId(current, faq.id),
                                            )
                                        }
                                        aria-expanded={open}
                                        aria-controls={`marketing-questions-${faq.id}`}
                                    >
                                        <span className="min-w-0 flex-1 text-lg leading-snug font-bold text-sabo-dark md:text-[25px]">
                                            {faq.question}
                                        </span>
                                        <QuestionsChevron open={open} />
                                    </button>

                                    {/*
                                      Keep answer mounted; animate grid rows so height
                                      expands/collapses without remount jump.
                                    */}
                                    <div
                                        id={`marketing-questions-${faq.id}`}
                                        className={cn(
                                            'grid transition-[grid-template-rows] ease-out',
                                            open
                                                ? 'grid-rows-[1fr]'
                                                : 'grid-rows-[0fr]',
                                            reduceMotion
                                                ? 'duration-0'
                                                : 'duration-300',
                                        )}
                                    >
                                        <div className="min-h-0 overflow-hidden">
                                            <p className="pt-3 text-base leading-normal font-light text-sabo-dark">
                                                {faq.answer}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </section>
    );
}
