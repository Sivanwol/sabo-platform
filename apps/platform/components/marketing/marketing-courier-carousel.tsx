'use client';

import Link from 'next/link';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { useEffect, useMemo, useState, type ReactNode } from 'react';
import { t } from '@/lib/i18n/he';

import { MarketingPager } from '@/components/marketing/marketing-pager';
import { cn } from '@/lib/utils';
import type {
    MarketingAudience,
    MarketingCourierItem,
} from '@/types/marketing';

const TRANSITION_MS = 500;
const DEFAULT_PORTRAIT = '/images/marketing/courier-card-portrait.jpg';
const DEFAULT_SHIPMENT_TYPES = ['חבילות', 'רהיטים', 'ציוד לעסקים'];

type CourierCardModel = {
    id: string;
    name: string;
    city: string | null;
    profile_image_url: string | null;
    vehicles: string[];
    tripsLabel: string;
    rating: string;
    ratingsCount: number;
    region: string;
    shipmentTypes: string[];
    activeCities: string[];
};

const MOCK_COURIERS: CourierCardModel[] = [
    {
        id: 'mock-1',
        name: 'יעקוב כהן',
        city: 'תל אביב',
        profile_image_url: DEFAULT_PORTRAIT,
        vehicles: ['מחסרית עד 3.5 טון'],
        tripsLabel: '147 משלוחים',
        rating: '4.9',
        ratingsCount: 38,
        region: 'תל אביב והמרכז',
        shipmentTypes: DEFAULT_SHIPMENT_TYPES,
        activeCities: ['תל אביב', 'רמת גן', 'חולון'],
    },
    {
        id: 'mock-2',
        name: 'אורי מזרחי',
        city: 'חיפה',
        profile_image_url: DEFAULT_PORTRAIT,
        vehicles: ['רכב פרטי'],
        tripsLabel: '147 משלוחים',
        rating: '4.9',
        ratingsCount: 24,
        region: 'חיפה והצפון',
        shipmentTypes: ['חבילות', 'מסמכים', 'מזון'],
        activeCities: ['חיפה', 'קריות', 'עכו'],
    },
    {
        id: 'mock-3',
        name: 'דנה לוי',
        city: 'ראשון לציון',
        profile_image_url: DEFAULT_PORTRAIT,
        vehicles: ['מסחרי קטן'],
        tripsLabel: '92 משלוחים',
        rating: '4.9',
        ratingsCount: 18,
        region: 'שפלה ומרכז',
        shipmentTypes: ['חבילות', 'רהיטים'],
        activeCities: ['ראשון לציון', 'רחובות', 'נס ציונה'],
    },
    {
        id: 'mock-4',
        name: 'סאמר חדד',
        city: 'אשדוד',
        profile_image_url: DEFAULT_PORTRAIT,
        vehicles: ['מסחרי קטן'],
        tripsLabel: '310 משלוחים',
        rating: '4.9',
        ratingsCount: 61,
        region: 'דרום ומישור החוף',
        shipmentTypes: ['חבילות', 'ציוד לעסקים', 'רהיטים'],
        activeCities: ['אשדוד', 'אשקלון', 'באר שבע'],
    },
];

type MarketingCourierCarouselProps = {
    audience: MarketingAudience;
    couriers: MarketingCourierItem[];
    cities: Array<{ id: number; name: string }>;
    intervalSeconds: number;
};

export function nextCourierIndex(current: number, length: number): number {
    if (length <= 0) {
        return 0;
    }

    return (current + 1) % length;
}

export function courierCarouselOffsets(length: number): Array<-1 | 0 | 1> {
    if (length <= 1) {
        return [0];
    }

    if (length === 2) {
        return [-1, 0];
    }

    return [-1, 0, 1];
}

/**
 * Figma "ללא בחירה" / לקוח show heading + yellow בחרו עיר only until a city
 * is picked. Figma שליח shows the profile stack straight away.
 */
export function shouldShowCourierProfileCards(
    hasCitySelection: boolean,
    audience: MarketingAudience = 'none',
): boolean {
    return audience === 'courier' || hasCitySelection;
}

const COURIER_STATS = [
    {
        labelKey: 'marketing.couriers.stats.activeCouriersLabel',
        valueKey: 'marketing.couriers.stats.activeCouriersValue',
    },
    {
        labelKey: 'marketing.couriers.stats.averageRatingLabel',
        valueKey: 'marketing.couriers.stats.averageRatingValue',
    },
    {
        labelKey: 'marketing.couriers.stats.activeCitiesLabel',
        valueKey: 'marketing.couriers.stats.activeCitiesValue',
    },
] as const;

export function resolveCourierCards(
    couriers: MarketingCourierItem[],
): CourierCardModel[] {
    const mapped =
        couriers.length > 0
            ? couriers.map(toCardModel)
            : MOCK_COURIERS.map((card) => ({ ...card }));

    if (mapped.length >= 3) {
        return mapped;
    }

    const ids = new Set(mapped.map((card) => card.id));

    for (const mock of MOCK_COURIERS) {
        if (mapped.length >= 3) {
            break;
        }

        if (ids.has(mock.id)) {
            continue;
        }

        mapped.push({ ...mock });
        ids.add(mock.id);
    }

    return mapped;
}

function toCardModel(courier: MarketingCourierItem): CourierCardModel {
    const parsed = parseCourierBio(courier.bio);
    const city = courier.city?.trim() || null;

    return {
        id: String(courier.id),
        name: courier.name,
        city,
        profile_image_url: courier.profile_image_url,
        vehicles: courier.vehicles.length > 0 ? courier.vehicles : ['אופנוע'],
        tripsLabel: parsed.tripsLabel,
        rating: parsed.rating,
        ratingsCount: parsed.ratingsCount,
        region: city ? `${city}` : 'ישראל',
        shipmentTypes: DEFAULT_SHIPMENT_TYPES,
        activeCities: city ? [city] : ['תל אביב', 'רמת גן', 'חולון'],
    };
}

function parseCourierBio(bio: string): {
    tripsLabel: string;
    rating: string;
    ratingsCount: number;
} {
    const tripsMatch = bio.match(/(\d+)\s*משלוח/);
    const ratingMatch = bio.match(/(\d+(?:\.\d+)?)/g);
    const ratingFromBio =
        ratingMatch && ratingMatch.length > 1
            ? ratingMatch[ratingMatch.length - 1]
            : ratingMatch?.[0];

    return {
        tripsLabel: tripsMatch
            ? `${tripsMatch[1]} משלוחים`
            : bio.trim() || 'משלוחים פעילים',
        rating:
            ratingFromBio && Number(ratingFromBio) <= 5 ? ratingFromBio : '4.9',
        ratingsCount: 12,
    };
}

/** The centered card plus its side neighbours; shared by the home, /shaliach and /esek carousels. */
export function CourierCardRing<T extends { id: string }>({
    items,
    activeIndex,
    cardSpread,
    renderCard,
}: {
    items: T[];
    activeIndex: number;
    cardSpread: number;
    renderCard: (item: T, featured: boolean) => ReactNode;
}) {
    const reduceMotion = useReducedMotion();

    return (
        <AnimatePresence initial={false}>
            {courierCarouselOffsets(items.length).map((offset) => {
                const item = items[(activeIndex + offset + items.length) % items.length];

                if (!item) {
                    return null;
                }

                const isCenter = offset === 0;

                return (
                    <motion.div
                        key={item.id}
                        className="absolute top-1/2 left-1/2 w-[min(100%,537px)] origin-center"
                        style={{ zIndex: isCenter ? 3 : 1 }}
                        initial={
                            reduceMotion
                                ? false
                                : {
                                      opacity: 0,
                                      scale: 0.86,
                                      x: '-50%',
                                      y: '-46%',
                                  }
                        }
                        animate={{
                            opacity: isCenter ? 1 : 0.92,
                            scale: isCenter ? 1 : 0.9,
                            x: `calc(-50% + ${offset * cardSpread}px)`,
                            y: isCenter ? '-50%' : '-46%',
                        }}
                        exit={
                            reduceMotion
                                ? undefined
                                : {
                                      opacity: 0,
                                      scale: 0.88,
                                  }
                        }
                        transition={{
                            duration: reduceMotion ? 0 : TRANSITION_MS / 1000,
                            ease: [0.22, 1, 0.36, 1],
                        }}
                    >
                        {renderCard(item, isCenter)}
                    </motion.div>
                );
            })}
        </AnimatePresence>
    );
}

export function MarketingCourierCarousel({
    audience,
    couriers,
    cities,
    intervalSeconds,
}: MarketingCourierCarouselProps) {
    
    const reduceMotion = useReducedMotion();
    const [cityId, setCityId] = useState('');
    const [open, setOpen] = useState(false);
    const [activeIndex, setActiveIndex] = useState(0);

    const cityName =
        cities.find((city) => String(city.id) === cityId)?.name ?? '';
    const isCourier = audience === 'courier';
    const showCards = shouldShowCourierProfileCards(
        Boolean(cityName),
        audience,
    );
    const cardSpread = isCourier ? 600 : 420;

    const allCards = useMemo(
        () => (showCards ? resolveCourierCards(couriers) : []),
        [couriers, showCards],
    );

    const filtered = useMemo(() => {
        if (!showCards) {
            return [];
        }

        if (!cityName) {
            return allCards;
        }

        const matches = allCards.filter((courier) =>
            (courier.city ?? '').includes(cityName),
        );

        return matches.length > 0 ? matches : allCards;
    }, [allCards, cityName, showCards]);

    const intervalMs = Math.max(5, intervalSeconds) * 1000;
    const safeIndex = filtered.length === 0 ? 0 : activeIndex % filtered.length;

    useEffect(() => {
        if (!showCards || filtered.length <= 1 || reduceMotion) {
            return;
        }

        const timer = window.setInterval(() => {
            setActiveIndex((current) =>
                nextCourierIndex(current, filtered.length),
            );
        }, intervalMs);

        return () => window.clearInterval(timer);
    }, [filtered.length, intervalMs, reduceMotion, showCards]);

    const cityPicker = (
        <div
            className={cn(
                'relative mx-auto w-full max-w-[529px]',
                isCourier
                    ? 'absolute inset-x-0 top-0 z-20 -translate-y-1/2'
                    : 'mt-8',
            )}
        >
            <button
                type="button"
                onClick={() => setOpen((current) => !current)}
                className={cn(
                    'flex h-[74px] w-full items-center justify-between rounded-full px-8 text-2xl font-medium text-sabo-black shadow-sabo-card md:h-[90px] md:text-[32px] lg:h-[119px] lg:text-[39px]',
                    isCourier ? 'bg-white' : 'bg-sabo-yellow',
                )}
                aria-expanded={open}
                aria-haspopup="listbox"
            >
                <span>
                    {cityName ||
                        (isCourier
                            ? t('marketing.deliveries.allCities')
                            : t('marketing.couriers.pickCity'))}
                </span>
                <img
                    src="/images/marketing/city-search.svg"
                    alt=""
                    className="size-10 shrink-0 lg:size-11"
                />
            </button>
            {open ? (
                <ul
                    className="absolute z-20 mt-2 max-h-64 w-full overflow-auto rounded-3xl bg-white py-2 text-end shadow-lg"
                    role="listbox"
                    data-lenis-prevent
                >
                    <li>
                        <button
                            type="button"
                            className="w-full px-6 py-3 text-lg hover:bg-sabo-surface"
                            onClick={() => {
                                setCityId('');
                                setActiveIndex(0);
                                setOpen(false);
                            }}
                        >
                            {t('marketing.deliveries.allCities')}
                        </button>
                    </li>
                    {cities.map((city) => (
                        <li key={city.id}>
                            <button
                                type="button"
                                className="w-full px-6 py-3 text-lg hover:bg-sabo-surface"
                                onClick={() => {
                                    setCityId(String(city.id));
                                    setActiveIndex(0);
                                    setOpen(false);
                                }}
                            >
                                {city.name}
                            </button>
                        </li>
                    ))}
                </ul>
            ) : null}
        </div>
    );

    const cardStage = showCards ? (
        <div
            className={cn(
                'relative mx-auto h-[660px] w-full overflow-hidden md:h-[680px]',
                isCourier ? 'mt-[min(38px,2.5vw)]' : 'mt-10 max-w-[1100px]',
            )}
            aria-live="polite"
        >
            <CourierCardRing
                items={filtered}
                activeIndex={safeIndex}
                cardSpread={cardSpread}
                renderCard={(courier, featured) => (
                    <CourierCard courier={courier} featured={featured} />
                )}
            />
        </div>
    ) : null;

    if (isCourier) {
        return (
            <section
                id="couriers"
                className="bg-white px-4 pt-16 md:px-8 md:pt-24"
                aria-label={t('marketing.couriers.headingCourier')}
            >
                <h2 className="text-center font-marketing text-3xl font-extrabold text-sabo-dark sm:text-5xl lg:text-[80px]">
                    {t('marketing.couriers.headingCourier')}
                </h2>
                {/* Figma Rectangle 61: pill straddles the slab top; recommendations close the slab below. */}
                <div className="relative mx-auto mt-[76px] w-full max-w-[1438px] rounded-t-sabo-panel bg-sabo-yellow px-4 pt-[74px] pb-[78px] md:mt-[84px] md:pt-[82px] lg:mt-[98.5px] lg:pt-[96px]">
                    {cityPicker}
                    <ul
                        className="flex flex-wrap items-center justify-center gap-4 lg:gap-[33px]"
                        dir="rtl"
                    >
                        {COURIER_STATS.map((stat) => (
                            <li
                                key={stat.labelKey}
                                className="flex h-[71px] min-w-[218px] items-center gap-2 rounded-full bg-white ps-[2px] pe-[21px] shadow-[0_0_5.37px_rgba(92,123,185,0.25)]"
                            >
                                <span className="flex size-[67px] shrink-0 items-center justify-center rounded-full bg-white text-[29.4px] font-bold text-sabo-red drop-shadow-[0_0_1.09px_rgba(0,0,0,0.25)]">
                                    {t(stat.valueKey)}
                                </span>
                                <span className="text-xl font-bold whitespace-nowrap text-black">
                                    {t(stat.labelKey)}
                                </span>
                            </li>
                        ))}
                    </ul>
                    {cardStage}
                    <MarketingPager
                        className="mt-6"
                        count={filtered.length}
                        activeIndex={safeIndex}
                        onSelect={setActiveIndex}
                    />
                </div>
            </section>
        );
    }

    return (
        <section
            id="couriers"
            className="bg-white px-4 py-16 md:px-8 md:py-24"
            aria-label={t('marketing.couriers.heading')}
        >
            <div className="mx-auto w-full max-w-[1200px] text-center">
                <h2 className="font-marketing text-3xl font-extrabold text-sabo-black sm:text-5xl lg:text-[80px]">
                    {t('marketing.couriers.heading')}
                </h2>
                <p className="mx-auto mt-4 max-w-4xl text-lg font-light text-sabo-gray md:text-2xl lg:text-[32px]">
                    {t('marketing.couriers.subheading')}
                </p>
                {cityPicker}
                {audience === 'customer' ? (
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="mx-auto mt-7 flex items-center justify-center gap-2 text-xl text-sabo-dark hover:underline lg:text-[25px]"
                    >
                        {/* ponytail: cities carry no coordinates, so this opens the picker instead of geolocating. Add lat/lng to cities to resolve the nearest one. */}
                        <span>{t('marketing.couriers.searchByLocation')}</span>
                        <img
                            src="/images/marketing/location-map.svg"
                            alt=""
                            width={24}
                            height={24}
                        />
                    </button>
                ) : null}
                {cardStage}
            </div>
        </section>
    );
}

function CourierCard({
    courier,
    featured,
}: {
    courier: CourierCardModel;
    featured: boolean;
}) {
    
    const portrait = courier.profile_image_url || DEFAULT_PORTRAIT;
    const vehicle = courier.vehicles[0] ?? '';
    const shipmentPreview = courier.shipmentTypes.slice(0, 3);
    const cityPreview = courier.activeCities.slice(0, 3);
    const profileHref = courier.id.startsWith('mock-')
        ? null
        : `/drivers/${courier.id}`;

    return (
        <article
            className={cn(
                'flex min-h-[540px] flex-col rounded-sabo-card bg-white p-5 text-end shadow-sabo-card sm:min-h-[600px] sm:p-6',
                !featured && 'pointer-events-none',
            )}
        >
            <div className="flex items-start gap-3">
                {/* RTL: text first → right, photo second → left (matches Figma). */}
                <div className="min-w-0 flex-1 pt-1">
                    <h3 className="truncate text-2xl font-bold text-sabo-dark sm:text-[32px]">
                        {courier.name}
                    </h3>
                    <p className="mt-1 text-lg font-light text-sabo-dark sm:text-[22px]">
                        {courier.tripsLabel}
                    </p>
                    <div
                        className="mt-3 flex flex-wrap items-center justify-end gap-2"
                        dir="ltr"
                    >
                        <span className="inline-flex h-[23px] w-[59px] items-center justify-center rounded-e-full bg-sabo-dark">
                            <img
                                src="/images/marketing/courier-rating-star.svg"
                                alt=""
                            />
                        </span>
                        <span className="text-sm font-bold text-sabo-dark sm:text-base">
                            {courier.rating}
                        </span>
                        <span className="text-sm font-light text-sabo-dark sm:text-base">
                            | {courier.ratingsCount}{' '}
                            {t('marketing.couriers.ratings')}
                        </span>
                    </div>
                    <div
                        className="mt-2 flex flex-wrap items-center justify-end gap-2"
                        dir="ltr"
                    >
                        <span className="inline-flex h-[23px] w-[59px] items-center justify-center rounded-e-full bg-sabo-red">
                            <img
                                src="/images/marketing/courier-map-pin.svg"
                                alt=""
                            />
                        </span>
                        <span className="text-sm font-light text-sabo-dark sm:text-base">
                            {courier.region}
                        </span>
                    </div>
                </div>
                <div className="relative h-[110px] w-[120px] shrink-0 overflow-hidden rounded-tl-[18px] rounded-br-[72px] bg-sabo-surface-muted sm:h-[130px] sm:w-[140px]">
                    <img
                        src={portrait}
                        alt=""
                        className="absolute inset-0 size-full object-cover"
                    />
                </div>
            </div>

            <div className="my-5 h-px bg-black/15" />

            <div className="space-y-1 text-end">
                <p className="text-base font-bold text-sabo-dark sm:text-xl">
                    {t('marketing.couriers.vehicle')}
                </p>
                <p className="text-sm font-light text-sabo-dark sm:text-lg">
                    {vehicle}
                </p>
            </div>

            <div className="my-4 h-px bg-black/15" />

            <div className="space-y-3 text-end">
                <p className="text-base font-bold text-sabo-dark sm:text-xl">
                    <span className="text-sabo-red">
                        {courier.shipmentTypes.length}
                    </span>{' '}
                    {t('marketing.couriers.shipmentTypes')}
                </p>
                <div className="flex flex-wrap justify-end gap-2">
                    {shipmentPreview.map((label) => (
                        <Chip key={label}>{label}</Chip>
                    ))}
                    <span className="text-sm font-bold text-sabo-dark sm:text-base">
                        {t('marketing.couriers.andMore')}
                    </span>
                </div>
            </div>

            <div className="my-4 h-px bg-black/15" />

            <div className="space-y-3 text-end">
                <p className="text-base font-bold text-sabo-dark sm:text-xl">
                    <span className="text-sabo-red">
                        {courier.activeCities.length}
                    </span>{' '}
                    {t('marketing.couriers.activeCities')}
                </p>
                <div className="flex flex-wrap justify-end gap-2">
                    {cityPreview.map((label) => (
                        <Chip key={label}>{label}</Chip>
                    ))}
                    <span className="text-sm font-bold text-sabo-dark sm:text-base">
                        {t('marketing.couriers.andMore')}
                    </span>
                </div>
            </div>

            <div className="mt-auto pt-6">
                {profileHref ? (
                    <Link
                        href={profileHref}
                        className="flex h-[56px] w-full items-center justify-center rounded-full bg-sabo-dark text-lg font-medium text-white transition-colors hover:bg-sabo-red sm:h-[62px]"
                    >
                        {t('marketing.couriers.viewProfile')}
                    </Link>
                ) : (
                    <span className="flex h-[56px] w-full items-center justify-center rounded-full bg-sabo-dark text-lg font-medium text-white sm:h-[62px]">
                        {t('marketing.couriers.viewProfile')}
                    </span>
                )}
            </div>
        </article>
    );
}

function Chip({ children }: { children: string }) {
    return (
        <span className="inline-flex min-h-[33px] items-center rounded-full bg-[#fdf5e0] px-4 text-sm font-light text-sabo-dark sm:text-base">
            {children}
        </span>
    );
}
