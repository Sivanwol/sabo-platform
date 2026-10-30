'use client';

import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import type { CSSProperties } from 'react';
import { useEffect, useState } from 'react';
import { t } from '@/lib/i18n/he';

import { MarketingPager } from '@/components/marketing/marketing-pager';
import { cn } from '@/lib/utils';

/**
 * Figma שליח section-categories (220:607) + list states (532:1754) + popovers (532:1841).
 * Row and popover share one key, so the title on the row is always the title in the popover.
 */
export const COURIER_SHIP_ITEMS = [
    { key: 'single', image: 'ship-single.png' },
    { key: 'pickup', image: 'ship-pickup.png' },
    { key: 'deliveriesList', image: 'ship-deliveries-list.png' },
    { key: 'pickupsList', image: 'ship-pickups-list.png' },
    { key: 'moving', image: 'ship-moving.png' },
    { key: 'heavy', image: 'ship-heavy.png' },
    { key: 'hourly', image: 'ship-hourly.png' },
    { key: 'perDelivery', image: 'ship-per-delivery.png' },
    { key: 'permanent', image: 'ship-permanent.png' },
] as const;

export type CourierShipKey = (typeof COURIER_SHIP_ITEMS)[number]['key'];

/** Three rows per scroll page; the next page's first row peeks in at the bottom. */
export const SHIP_ITEMS_PER_PAGE = 3;

/** The list pages itself forward on this timer. */
export const SHIP_ROTATE_MS = 40_000;

export function shipPageCount(total: number): number {
    return Math.ceil(total / SHIP_ITEMS_PER_PAGE);
}

export function nextShipPage(current: number, pages: number): number {
    return pages <= 0 ? 0 : (current + 1) % pages;
}

const SLAB_VARS = {
    '--ship-row': 'min(122px,8.07vw)',
    '--ship-gap': 'min(29px,1.92vw)',
} as CSSProperties;

/** Advertiser (Figma 386:76): the same band on a yellow slab with a dark heading. */
export function CourierShipTypes({
    variant = 'courier',
}: {
    variant?: 'courier' | 'advertiser';
}) {
    const advertiser = variant === 'advertiser';
    const reduceMotion = useReducedMotion();
    const pages = shipPageCount(COURIER_SHIP_ITEMS.length);
    const [page, setPage] = useState(0);
    const [selected, setSelected] = useState<CourierShipKey | null>(null);
    const popoverOpen = selected !== null;
    const selectedItem = COURIER_SHIP_ITEMS.find(
        (item) => item.key === selected,
    );

    useEffect(() => {
        // Paused while a popover is open; a page change or close restarts the 40s.
        if (popoverOpen) {
            return;
        }

        const timer = window.setTimeout(
            () => setPage((current) => nextShipPage(current, pages)),
            SHIP_ROTATE_MS,
        );

        return () => window.clearTimeout(timer);
    }, [page, popoverOpen, pages]);

    return (
        <section className="bg-white px-4 pt-16 pb-24 md:px-8 md:pt-24 lg:pb-32">
            {/* dir=ltr locks Figma physical sides: rows left, heading + photo right. */}
            <div
                dir="ltr"
                className="relative mx-auto flex w-full max-w-[1376px] items-start gap-[min(39px,2.6vw)]"
                style={SLAB_VARS}
            >
                <MarketingPager
                    count={pages}
                    activeIndex={page}
                    onSelect={setPage}
                    orientation="vertical"
                    tone="dark"
                    className="hidden w-[13px] shrink-0 justify-start pt-[min(122px,8.07vw)] lg:flex"
                />

                <div className="relative min-w-0 flex-1">
                    <div
                        className={cn(
                            'relative flex flex-col overflow-hidden rounded-sabo-panel lg:block lg:h-[min(575px,38vw)]',
                            advertiser ? 'bg-sabo-yellow' : 'bg-sabo-dark',
                        )}
                    >
                        <h2
                            dir="rtl"
                            aria-hidden={popoverOpen}
                            className={cn(
                                'order-1 px-6 pt-8 text-start font-marketing text-4xl leading-none font-extrabold whitespace-pre-line transition-opacity duration-300 sm:text-5xl lg:absolute lg:top-[min(78px,5.16vw)] lg:right-[3.85%] lg:p-0 lg:text-[min(80px,5.29vw)] lg:leading-[1.2]',
                                advertiser ? 'text-sabo-dark' : 'text-white',
                                popoverOpen && 'opacity-0',
                            )}
                        >
                            {t(
                                advertiser
                                    ? 'marketing.advertiserShipTypes.heading'
                                    : 'marketing.courierShipTypes.heading',
                            )}
                        </h2>

                        <div className="order-2 lg:absolute lg:top-[min(30px,2vw)] lg:bottom-0 lg:left-0 lg:w-[47.2%] lg:overflow-hidden">
                            <ul
                                style={{ '--ship-page': page } as CSSProperties}
                                className="mt-6 flex flex-col gap-4 pb-8 lg:mt-0 lg:translate-y-[calc(var(--ship-page)*-3*(var(--ship-row)+var(--ship-gap)))] lg:gap-[var(--ship-gap)] lg:pt-[calc(min(55px,3.64vw)-min(30px,2vw))] lg:pb-0 lg:transition-transform lg:duration-700 lg:ease-in-out motion-reduce:lg:transition-none"
                            >
                                {COURIER_SHIP_ITEMS.map((item) => (
                                    <ShipRow
                                        key={item.key}
                                        title={t(
                                            `marketing.courierShipTypes.items.${item.key}.title`,
                                        )}
                                        selected={item.key === selected}
                                        advertiser={advertiser}
                                        onClick={() =>
                                            setSelected(
                                                item.key === selected
                                                    ? null
                                                    : item.key,
                                            )
                                        }
                                    />
                                ))}
                            </ul>
                        </div>

                        <AnimatePresence>
                            {selectedItem ? (
                                <div
                                    key="positioner"
                                    className="absolute inset-x-3 top-3 z-20 lg:inset-x-auto lg:top-1/2 lg:right-[2.5%] lg:w-[47%] lg:-translate-y-1/2"
                                >
                                    <motion.div
                                        id="courier-ship-popover"
                                        role="dialog"
                                        aria-label={t(
                                            `marketing.courierShipTypes.items.${selectedItem.key}.title`,
                                        )}
                                        initial={
                                            reduceMotion
                                                ? false
                                                : { opacity: 0, y: 12 }
                                        }
                                        animate={{ opacity: 1, y: 0 }}
                                        exit={
                                            reduceMotion
                                                ? undefined
                                                : { opacity: 0, y: 12 }
                                        }
                                        transition={{ duration: 0.22 }}
                                    >
                                        <ShipPopover
                                            itemKey={selectedItem.key}
                                            image={`/images/marketing/courier/${selectedItem.image}`}
                                            onClose={() => setSelected(null)}
                                        />
                                    </motion.div>
                                </div>
                            ) : null}
                        </AnimatePresence>
                    </div>
                </div>
            </div>
        </section>
    );
}

function ShipRow({
    title,
    selected,
    advertiser,
    onClick,
}: {
    title: string;
    selected: boolean;
    advertiser: boolean;
    onClick: () => void;
}) {
    return (
        <li className="shrink-0">
            <button
                type="button"
                dir="rtl"
                aria-expanded={selected}
                aria-controls="courier-ship-popover"
                onClick={onClick}
                className={cn(
                    'group relative flex h-[var(--ship-row)] min-h-[72px] items-center rounded-r-full text-start font-marketing text-[clamp(1.5rem,3.04vw,46px)] leading-none font-extrabold whitespace-nowrap transition-[width,background-color,color] duration-300 focus-visible:outline-2 focus-visible:outline-offset-2',
                    advertiser
                        ? 'focus-visible:outline-sabo-dark'
                        : 'focus-visible:outline-sabo-yellow',
                    selected
                        ? cn(
                              'w-[94%] lg:w-full',
                              advertiser
                                  ? 'bg-sabo-dark text-white'
                                  : 'bg-sabo-yellow text-sabo-dark',
                          )
                        : 'w-[82%] bg-sabo-red text-white hover:w-[94%] hover:bg-sabo-dark hover:ring-1 hover:ring-white/25 lg:w-[86.9%] lg:hover:w-full',
                )}
            >
                {/* Text right edge stays at Figma x=441 of the row in every state. */}
                <span
                    className={cn(
                        'absolute inset-y-0 left-0 flex items-center transition-[width] duration-300',
                        selected
                            ? 'w-[70.6%]'
                            : 'w-[81.2%] group-hover:w-[70.6%]',
                    )}
                >
                    <span className="w-full text-start">{title}</span>
                </span>
                <span
                    aria-hidden
                    className={cn(
                        'absolute top-1/2 left-[min(28px,4.5%)] flex size-[min(79px,5.22vw)] min-h-12 min-w-12 -translate-y-1/2 items-center justify-center rounded-full transition-opacity duration-300',
                        selected
                            ? cn(
                                  'opacity-100',
                                  advertiser ? 'bg-white' : 'bg-sabo-dark',
                              )
                            : 'bg-white opacity-0 group-hover:opacity-100',
                    )}
                >
                    <img
                        src={
                            selected && !advertiser
                                ? '/images/marketing/type-arrow-light.svg'
                                : '/images/marketing/type-arrow-dark.svg'
                        }
                        alt=""
                        width={22}
                        height={21}
                        className="w-[28%]"
                    />
                </span>
            </button>
        </li>
    );
}

/** Figma 532:1841 card: title + copy on the right, illustration on the left, X in the corner. */
function ShipPopover({
    itemKey,
    image,
    onClose,
}: {
    itemKey: CourierShipKey;
    image: string;
    onClose: () => void;
}) {
    

    return (
        <article
            dir="rtl"
            className="relative flex flex-col items-center gap-4 rounded-sabo-card bg-white p-5 shadow-sabo-card sm:flex-row-reverse sm:gap-6 sm:p-7"
            onKeyDown={(event) => {
                if (event.key === 'Escape') {
                    onClose();
                }
            }}
        >
            <button
                type="button"
                onClick={onClose}
                aria-label={t('marketing.courierShipTypes.close')}
                className="absolute end-4 top-4 flex size-8 items-center justify-center rounded-full hover:bg-sabo-surface-muted focus-visible:outline-2 focus-visible:outline-sabo-dark"
            >
                <img
                    src="/images/marketing/courier/popover-close.svg"
                    alt=""
                    width={26}
                    height={25}
                    className="size-[18px]"
                />
            </button>

            <div className="min-w-0 flex-1 text-start">
                <h3 className="pe-8 font-marketing text-[clamp(1.5rem,2.6vw,2.5rem)] leading-tight font-extrabold text-sabo-dark">
                    {t(`marketing.courierShipTypes.items.${itemKey}.title`)}
                </h3>
                <p className="mt-2 text-[clamp(0.875rem,1.15vw,1.0625rem)] leading-[1.35] font-light text-sabo-dark">
                    {t(`marketing.courierShipTypes.items.${itemKey}.body`)}
                </p>
            </div>

            <img
                src={image}
                alt=""
                width={468}
                height={316}
                className="w-[min(100%,260px)] shrink-0 object-contain sm:w-[38%]"
            />
        </article>
    );
}
