'use client';

import Link from 'next/link';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { useEffect, useRef, useState } from 'react';
import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';
import type {
    MarketingAudience,
    MarketingDeliveryItem,
    MarketingHomePayload,
    MarketingHomeRoutes,
} from '@/types/marketing';

/**
 * Featured + horizontal trail (2 full + peek). Circular over N payload items —
 * never hardcodes only 3 stacked trailers.
 */
export const DELIVERY_VISIBLE_COUNT = 4;
/** Trail ≈ 51% of featured (Figma 302.45 / 590.24). */
const TRAIL_SCALE = 302.45 / 590.24;
const FEATURED_W = 590;
const FEATURED_H = 607;
const TRAIL_W = FEATURED_W * TRAIL_SCALE;
const TRAIL_GAP = 49;
/** Figma: trail top relative to featured top ≈ 290px. */
const TRAIL_TOP = 290;
/** Figma: first trail left relative to featured left ≈ 639px. */
const TRAIL_LEFT = 639;
const STAGE_H = FEATURED_H;
const STAGE_W = TRAIL_LEFT + TRAIL_W * 3 + TRAIL_GAP * 2;
const TRANSITION_S = 0.9;
const DEFAULT_INTERVAL_SECONDS = 40;
const EASE = [0.22, 1, 0.36, 1] as const;
/** Exit travel toward the left edge / outside the green frame. */
const FEATURED_EXIT_X = -Math.round(FEATURED_W * 0.42);

type DeliveryCardData = MarketingDeliveryItem & {
    deadline_label?: string;
    offers_label?: string;
};

type MarketingDeliveriesProps = {
    audience: MarketingAudience;
    deliveries: MarketingHomePayload['deliveries'];
    intervalSeconds: number;
    routes: MarketingHomeRoutes;
};

type SlotPose = {
    x: number;
    y: number;
    scale: number;
    zIndex: number;
};

export function deliveriesForBoard(
    items: MarketingDeliveryItem[],
): DeliveryCardData[] {
    return items;
}

export function nextDeliveryIndex(current: number, length: number): number {
    if (length <= 0) {
        return 0;
    }

    return (current + 1) % length;
}

/**
 * Circular window starting at activeIndex.
 * Index 0 = featured (left); 1..n-1 = horizontal trail toward the right edge.
 */
export function visibleDeliverySlots<T>(
    items: T[],
    activeIndex: number,
    count: number,
): T[] {
    if (items.length === 0) {
        return [];
    }

    const slots: T[] = [];
    const limit = Math.min(count, items.length);

    for (let offset = 0; offset < limit; offset++) {
        slots.push(items[(activeIndex + offset) % items.length]!);
    }

    return slots;
}

export function deliveryTrailSlots<T>(window: T[]): T[] {
    return window.slice(1);
}

export function deliverySlotPose(slot: number): SlotPose {
    if (slot <= 0) {
        return { x: 0, y: 0, scale: 1, zIndex: 20 };
    }

    return {
        x: TRAIL_LEFT + (slot - 1) * (TRAIL_W + TRAIL_GAP),
        y: TRAIL_TOP,
        scale: TRAIL_SCALE,
        zIndex: 10 - slot,
    };
}

export function MarketingDeliveries({
    audience,
    deliveries,
    intervalSeconds,
    routes,
}: MarketingDeliveriesProps) {
    
    const reduceMotion = useReducedMotion();
    const cards = deliveriesForBoard(deliveries.items);
    const isCustomer = audience === 'customer';
    const [activeIndex, setActiveIndex] = useState(0);
    const [stageScale, setStageScale] = useState(1);
    const stageRef = useRef<HTMLDivElement>(null);
    const intervalMs =
        Math.max(5, intervalSeconds || DEFAULT_INTERVAL_SECONDS) * 1000;

    useEffect(() => {
        if (cards.length <= 1) {
            return;
        }

        const timer = window.setInterval(() => {
            setActiveIndex((current) =>
                nextDeliveryIndex(current, cards.length),
            );
        }, intervalMs);

        return () => window.clearInterval(timer);
    }, [cards.length, intervalMs]);

    useEffect(() => {
        const node = stageRef.current;

        if (!node || typeof ResizeObserver === 'undefined') {
            return;
        }

        const update = () => {
            const width = node.clientWidth;

            if (width <= 0) {
                return;
            }

            setStageScale(Math.min(1, width / STAGE_W));
        };

        update();
        const observer = new ResizeObserver(update);
        observer.observe(node);

        return () => observer.disconnect();
    }, []);

    const windowCards = visibleDeliverySlots(
        cards,
        activeIndex,
        DELIVERY_VISIBLE_COUNT,
    );
    const featuredCard = windowCards[0];
    const trailCards = deliveryTrailSlots(windowCards);

    return (
        <section
            id="deliveries"
            className="bg-white px-4 py-12 md:px-8 md:py-16"
            aria-label={t('marketing.deliveries.heading')}
        >
            <div className="mx-auto w-full max-w-[1400px]">
                <div className="relative max-h-[788px] overflow-hidden rounded-sabo-panel bg-sabo-dark px-5 py-8 text-white sm:px-8 md:px-9 md:py-10">
                    {/*
                      Figma: featured LEFT + title/CTAs TOP-RIGHT + trail BOTTOM-RIGHT.
                      Stage is LTR for physical card poses. Title docks with physical
                      `right-0` — never `dir=rtl` + `justify-end` (RTL end = LEFT →
                      overlays the featured white card).
                    */}
                    <div className="relative" dir="ltr">
                        <div className="relative z-30 mb-6 flex justify-center lg:absolute lg:top-0 lg:right-0 lg:left-auto lg:mb-0 lg:w-[min(100%,745px)]">
                            <div
                                className="w-full max-w-[745px] text-center lg:text-end"
                                dir="rtl"
                            >
                                <h2 className="font-marketing text-3xl leading-tight font-extrabold sm:text-5xl lg:text-[64px] lg:leading-[80px]">
                                    {t('marketing.deliveries.heading')}
                                </h2>
                                <p className="mt-1 text-lg font-light text-white/85 sm:text-2xl lg:text-[36px] lg:leading-[54px]">
                                    {t('marketing.deliveries.subheading')}
                                </p>
                                <div className="mt-6 flex flex-col items-center gap-3 sm:flex-row sm:justify-center lg:justify-start lg:gap-[21px]">
                                    <Link
                                        href={
                                            isCustomer
                                                ? routes.registerBusiness
                                                : routes.registerCourier
                                        }
                                        className="inline-flex min-h-[62px] min-w-[217px] items-center justify-center rounded-full bg-sabo-yellow px-8 text-lg font-medium text-sabo-black transition-colors hover:bg-white"
                                    >
                                        {isCustomer
                                            ? t(
                                                  'marketing.deliveries.publishShipment',
                                              )
                                            : t(
                                                  'marketing.cta.registerCourier',
                                              )}
                                    </Link>
                                    <Link
                                        href={routes.board}
                                        className="inline-flex min-h-[62px] min-w-[217px] items-center justify-center rounded-full border border-sabo-yellow bg-transparent px-8 text-lg font-medium text-white transition-colors hover:bg-sabo-yellow hover:text-sabo-black"
                                    >
                                        {t('marketing.deliveries.allAds')}
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <div
                            ref={stageRef}
                            className="relative w-full overflow-hidden [perspective:1400px]"
                            style={{ height: STAGE_H * stageScale }}
                            aria-live="polite"
                        >
                            <div
                                className="absolute top-0 left-0 origin-top-left"
                                style={{
                                    width: STAGE_W,
                                    height: STAGE_H,
                                    transform: `scale(${stageScale})`,
                                    transformStyle: 'preserve-3d',
                                }}
                            >
                                {/*
                                  Featured uses a slot-scoped key so advancing always
                                  unmounts the large card (flip/fade exit). Trail keys
                                  stay stable so cards slide left and enlarge into the
                                  featured pose — never morph the exiting cube into a
                                  trailer when N <= visible window.
                                */}
                                <AnimatePresence initial={false}>
                                    {featuredCard ? (
                                        <motion.div
                                            key={`featured-${featuredCard.id}`}
                                            className="absolute top-0 left-0 origin-top-left"
                                            style={{
                                                width: FEATURED_W,
                                                height: FEATURED_H,
                                                zIndex: 20,
                                                transformStyle: 'preserve-3d',
                                                backfaceVisibility: 'hidden',
                                            }}
                                            initial={
                                                reduceMotion
                                                    ? false
                                                    : {
                                                          opacity: 0.85,
                                                          x: TRAIL_LEFT,
                                                          y: TRAIL_TOP,
                                                          scale: TRAIL_SCALE,
                                                          rotateY: 8,
                                                          transformPerspective: 1400,
                                                      }
                                            }
                                            animate={{
                                                opacity: 1,
                                                x: 0,
                                                y: 0,
                                                scale: 1,
                                                rotateY: 0,
                                                transformPerspective: 1400,
                                            }}
                                            exit={
                                                reduceMotion
                                                    ? { opacity: 0 }
                                                    : {
                                                          opacity: 0,
                                                          x: FEATURED_EXIT_X,
                                                          y: 36,
                                                          scale: 0.62,
                                                          rotateY: -88,
                                                          filter: 'blur(4px)',
                                                          transformPerspective: 1400,
                                                      }
                                            }
                                            transition={{
                                                duration: reduceMotion
                                                    ? 0.2
                                                    : TRANSITION_S,
                                                ease: EASE,
                                            }}
                                        >
                                            <DeliveryCard
                                                item={featuredCard}
                                                featured
                                            />
                                        </motion.div>
                                    ) : null}
                                </AnimatePresence>

                                <AnimatePresence initial={false}>
                                    {trailCards.map((item, trailIndex) => {
                                        const slot = trailIndex + 1;
                                        const pose = deliverySlotPose(slot);
                                        const isIncoming =
                                            trailIndex ===
                                            trailCards.length - 1;

                                        return (
                                            <motion.div
                                                key={`trail-${item.id}`}
                                                className="absolute top-0 left-0 origin-top-left"
                                                style={{
                                                    width: FEATURED_W,
                                                    height: FEATURED_H,
                                                    zIndex: pose.zIndex,
                                                }}
                                                initial={
                                                    reduceMotion
                                                        ? false
                                                        : isIncoming
                                                          ? {
                                                                opacity: 0,
                                                                x:
                                                                    pose.x +
                                                                    TRAIL_W +
                                                                    TRAIL_GAP,
                                                                y: pose.y,
                                                                scale:
                                                                    pose.scale *
                                                                    0.92,
                                                            }
                                                          : false
                                                }
                                                animate={{
                                                    opacity: 1,
                                                    x: pose.x,
                                                    y: pose.y,
                                                    scale: pose.scale,
                                                }}
                                                exit={{ opacity: 0 }}
                                                transition={{
                                                    duration: reduceMotion
                                                        ? 0.2
                                                        : TRANSITION_S,
                                                    ease: EASE,
                                                    opacity: {
                                                        duration: 0.15,
                                                    },
                                                }}
                                            >
                                                <DeliveryCard
                                                    item={item}
                                                    featured={false}
                                                />
                                            </motion.div>
                                        );
                                    })}
                                </AnimatePresence>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

function DeliveryCard({
    item,
    featured,
}: {
    item: DeliveryCardData;
    featured: boolean;
}) {
    const from = shortPlace(item.pickup) || item.city || '';
    const to = shortPlace(item.destination) || item.city || '';
    const price = Math.round(item.compensation_amount_minor / 100);
    const weightLabel =
        item.weight_kg != null && item.weight_kg !== ''
            ? `${item.weight_kg} ק״ג`
            : null;

    return (
        <article
            dir="rtl"
            className={cn(
                'flex h-full w-full flex-col overflow-hidden rounded-sabo-card bg-white text-sabo-dark shadow-sabo-card',
                featured ? 'ring-0' : 'pointer-events-none',
            )}
        >
            <div className="relative shrink-0 p-3 pb-0">
                <img
                    src="/images/marketing/ad-preview-map.png"
                    alt=""
                    className="h-[295px] w-full rounded-[22px] object-cover"
                />
                {from || to ? (
                    <div
                        dir="ltr"
                        className="absolute inset-x-[14%] top-3 flex items-center justify-center gap-2 rounded-b-[15px] bg-white px-3 py-1 text-sm font-bold text-sabo-dark sm:text-xl"
                    >
                        <span>{from}</span>
                        <img
                            src="/images/marketing/ad-route.svg"
                            alt=""
                            className="h-2 w-14"
                        />
                        <span>{to}</span>
                    </div>
                ) : null}
            </div>

            <div className="flex flex-1 items-end justify-between gap-3 px-5 pt-3 pb-5">
                <div className="shrink-0 text-start" dir="ltr">
                    <div className="mb-3 flex gap-2">
                        <img
                            src="/images/marketing/ad-icon-bike.svg"
                            alt=""
                            className="size-[33px]"
                        />
                        <img
                            src="/images/marketing/ad-icon-car.svg"
                            alt=""
                            className="size-[33px]"
                        />
                    </div>
                    <p className="leading-none font-bold text-sabo-dark">
                        <span className="text-[33px]">₪</span>
                        <span className="text-[46px]">
                            {price.toLocaleString('he-IL')}
                        </span>
                    </p>
                </div>

                <div className="min-w-0 text-end">
                    <p className="text-[13px] text-sabo-gray">
                        #{item.public_number}
                    </p>
                    <h3 className="text-[25px] leading-tight font-bold text-sabo-dark">
                        {item.title}
                    </h3>
                    <ul className="mt-3 space-y-2 text-lg font-light text-sabo-gray">
                        {item.deadline_label ? (
                            <li className="flex items-center justify-end gap-2.5">
                                <span>{item.deadline_label}</span>
                                <img
                                    src="/images/marketing/ad-icon-time.svg"
                                    alt=""
                                    className="size-4"
                                />
                            </li>
                        ) : item.city ? (
                            <li className="flex items-center justify-end gap-2.5">
                                <span>{item.city}</span>
                                <img
                                    src="/images/marketing/ad-icon-time.svg"
                                    alt=""
                                    className="size-4"
                                />
                            </li>
                        ) : null}
                        {weightLabel ? (
                            <li className="flex items-center justify-end gap-1.5">
                                <span>{weightLabel}</span>
                                <img
                                    src="/images/marketing/ad-icon-weight.svg"
                                    alt=""
                                    className="size-6"
                                />
                            </li>
                        ) : null}
                        {item.offers_label ? (
                            <li className="flex items-center justify-end gap-1.5">
                                <span>{item.offers_label}</span>
                                <img
                                    src="/images/marketing/ad-icon-offers.svg"
                                    alt=""
                                    className="size-5"
                                />
                            </li>
                        ) : null}
                    </ul>
                </div>
            </div>
        </article>
    );
}

function shortPlace(value: string | null): string {
    if (!value) {
        return '';
    }

    const parts = value.split(',');

    return (parts[parts.length - 1] ?? value).trim();
}
