'use client';

import { useState } from 'react';
import { t } from '@/lib/i18n/he';

import { CourierShipTypes } from '@/components/marketing/courier-ship-types';
import { cn } from '@/lib/utils';
import type { MarketingAudience } from '@/types/marketing';

/**
 * Figma לקוח (87:4612) is the yellow ship-types slab. The courier landing page
 * (220:607) has its own interactive band, and ללא בחירה has neither.
 */
const CUSTOMER_VARIANT = {
    headingKey: 'marketing.shipTypes.heading',
    itemKeys: [
        'marketing.shipTypes.single',
        'marketing.shipTypes.list',
        'marketing.shipTypes.recurring',
        'marketing.shipTypes.temporary',
    ],
    slab: 'bg-sabo-yellow',
    heading: 'text-sabo-dark',
    activePill: 'bg-sabo-dark text-white',
    activeCircle: 'bg-white',
    arrow: '/images/marketing/type-arrow-dark.svg',
} as const;

/** Figma highlights the third row at rest. */
const DEFAULT_ACTIVE_INDEX = 2;

export function typeBandForAudience(
    audience: MarketingAudience,
): typeof CUSTOMER_VARIANT | null {
    return audience === 'customer' ? CUSTOMER_VARIANT : null;
}

type MarketingShipTypesProps = {
    audience: MarketingAudience;
};

export function MarketingShipTypes({ audience }: MarketingShipTypesProps) {
    
    const [activeIndex, setActiveIndex] = useState(DEFAULT_ACTIVE_INDEX);
    const variant = typeBandForAudience(audience);

    if (audience === 'courier') {
        return <CourierShipTypes />;
    }

    if (!variant) {
        return null;
    }

    return (
        <section className="bg-white px-4 pt-16 pb-24 md:px-8 md:pt-24 lg:pb-32">
            {/* dir=ltr locks Figma physical sides: rows left, heading + photo right. */}
            <div
                dir="ltr"
                className="relative mx-auto flex w-full max-w-[1376px] items-start gap-[min(39px,2.6vw)]"
            >
                {/* ponytail: static scroll mark (Figma Rectangle 58 + Ellipses 7/8); does not track list scroll. */}
                <div
                    aria-hidden
                    className="hidden w-[13px] shrink-0 flex-col items-center pt-[min(122px,8.07vw)] lg:flex"
                >
                    <span className="h-[min(229px,15.15vw)] w-[10px] rounded-full bg-sabo-dark/65" />
                    <span className="mt-[31px] size-[13px] rounded-full bg-sabo-dark/65" />
                    <span className="mt-[30px] size-[13px] rounded-full bg-sabo-dark/65" />
                </div>

                <div className="relative min-w-0 flex-1">
                    <div
                        className={cn(
                            'relative flex flex-col overflow-hidden rounded-sabo-panel lg:block lg:h-[min(575px,38vw)]',
                            variant.slab,
                        )}
                    >
                        <h2
                            dir="rtl"
                            className={cn(
                                'order-1 px-6 pt-8 text-start font-marketing text-4xl leading-none font-extrabold whitespace-pre-line sm:text-5xl lg:absolute lg:top-[min(78px,5.16vw)] lg:right-[3.85%] lg:p-0 lg:text-[min(80px,5.29vw)] lg:leading-[1.2]',
                                variant.heading,
                            )}
                        >
                            {t(variant.headingKey)}
                        </h2>

                        <ul
                            data-lenis-prevent
                            className="order-2 mt-6 flex [scrollbar-width:none] flex-col gap-4 pb-8 lg:absolute lg:inset-y-0 lg:left-0 lg:mt-0 lg:w-[47.2%] lg:gap-[min(29px,1.92vw)] lg:overflow-y-auto lg:pt-[min(55px,3.64vw)] lg:pb-0 [&::-webkit-scrollbar]:hidden"
                        >
                            {variant.itemKeys.map((key, index) => {
                                const active = index === activeIndex;

                                return (
                                    <li
                                        key={key}
                                        dir="rtl"
                                        onMouseEnter={() =>
                                            setActiveIndex(index)
                                        }
                                        className={cn(
                                            'relative flex h-[min(122px,8.07vw)] min-h-[72px] shrink-0 items-center rounded-r-full font-marketing text-[clamp(1.5rem,3.04vw,46px)] leading-none font-extrabold whitespace-nowrap transition-[width,background-color,color] duration-300',
                                            active
                                                ? cn(
                                                      'w-[94%] lg:w-full',
                                                      variant.activePill,
                                                  )
                                                : 'w-[82%] bg-sabo-red text-white lg:w-[86.9%]',
                                        )}
                                    >
                                        {/* Text right edge stays at Figma x=441 of the row in both states. */}
                                        <span
                                            className={cn(
                                                'absolute inset-y-0 left-0 flex items-center transition-[width] duration-300',
                                                active
                                                    ? 'w-[70.6%]'
                                                    : 'w-[81.2%]',
                                            )}
                                        >
                                            <span className="w-full text-start">
                                                {t(key)}
                                            </span>
                                        </span>
                                        {active ? (
                                            <span
                                                aria-hidden
                                                className={cn(
                                                    'absolute top-1/2 left-[min(28px,4.5%)] flex size-[min(79px,5.22vw)] min-h-12 min-w-12 -translate-y-1/2 items-center justify-center rounded-full',
                                                    variant.activeCircle,
                                                )}
                                            >
                                                <img
                                                    src={variant.arrow}
                                                    alt=""
                                                    width={22}
                                                    height={21}
                                                    className="w-[28%]"
                                                />
                                            </span>
                                        ) : null}
                                    </li>
                                );
                            })}
                        </ul>
                    </div>

                    <img
                        src="/images/marketing/ship-type.png"
                        alt=""
                        width={1238}
                        height={1082}
                        className="pointer-events-none mx-auto -mt-16 w-full max-w-[420px] object-contain lg:absolute lg:top-[min(147px,9.72vw)] lg:right-[0.45%] lg:mt-0 lg:w-[46.7%] lg:max-w-none"
                    />
                </div>
            </div>
        </section>
    );
}
