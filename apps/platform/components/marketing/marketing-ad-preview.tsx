import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';
import type { MarketingAdPreviewOffer } from '@/types/marketing';

/** Advertiser offers also carry the courier photo and the Figma badge flags. */
type Offer = MarketingAdPreviewOffer & {
    photo_url?: string;
    lowest_price?: boolean;
    courier_pending?: boolean;
};

/** Figma Group 103/102/104/105 — visual LTR 2×2 order: TL, TR, BL, BR (home only). */
const OFFERS: Offer[] = [
    {
        name: 'אורי מזרחי',
        trips: '147 משלוחים',
        eta: '17:00',
        weight: '15 ק״ג',
        price: '120',
        rating: '4.9',
    },
    {
        name: 'יעקוב כהן',
        trips: '147 משלוחים',
        eta: '20:00',
        weight: '15 ק״ג',
        price: '95',
        rating: '4.9',
    },
    {
        name: 'סאמר חדד',
        trips: '310 משלוחים',
        eta: '21:00',
        weight: '12 ק״ג',
        price: '60',
        rating: '4.9',
    },
    {
        name: 'דנה לוי',
        trips: '92 משלוחים',
        eta: '18:30',
        weight: '20 ק״ג',
        price: '80',
        rating: '4.8',
    },
];

const SHADOW = 'shadow-sabo-card';

export function MarketingAdPreview({
    variant = 'home',
    offers: offersProp,
    closing,
}: {
    variant?: 'home' | 'courier' | 'advertiser';
    offers?: Offer[];
    /** Advertiser only: the line under the cards. */
    closing?: string;
}) {
    const courier = variant === 'courier';
    const advertiser = variant === 'advertiser';
    const darkBand = courier || advertiser;
    const copyKey = advertiser
        ? 'marketing.advertiserAdPreview'
        : 'marketing.courierAdPreview';
    const offers = offersProp ?? OFFERS;

    return (
        <section
            id={courier ? 'about' : undefined}
            className={cn(
                'px-4 py-16 md:px-8 md:py-24',
                darkBand ? 'relative bg-white' : 'bg-white',
            )}
        >
            {darkBand ? (
                // Figma bg-panel 220:112: dark band behind the heading and the top of the cards.
                <div
                    aria-hidden
                    className="absolute inset-x-0 top-0 bottom-[20%] rounded-sabo-panel bg-sabo-dark"
                />
            ) : null}
            <div className="relative mx-auto w-full max-w-[1400px]">
                {darkBand ? (
                    <div className="text-center text-white">
                        <h2 className="font-marketing text-4xl leading-none font-extrabold whitespace-pre-line sm:text-5xl lg:text-[80px] lg:leading-[1.05]">
                            {t(`${copyKey}.heading`)}
                        </h2>
                        <p className="mt-2 text-xl font-normal md:text-3xl lg:text-[54px] lg:leading-none">
                            {t(`${copyKey}.subheading`)}
                        </p>
                        <p className="mx-auto mt-4 max-w-[594px] text-base leading-[120.5%] font-light text-white/90 lg:text-[22px]">
                            {t(`${copyKey}.body`)}
                        </p>
                    </div>
                ) : (
                    <div className="text-center">
                        <p className="font-marketing text-3xl font-extrabold text-sabo-black sm:text-5xl lg:text-[80px]">
                            {t('marketing.adPreview.eyebrow')}
                        </p>
                        <h2 className="mt-2 font-marketing text-3xl font-extrabold text-sabo-black sm:text-5xl lg:text-[80px]">
                            {t('marketing.adPreview.heading')}
                        </h2>
                        <p className="mt-3 text-lg font-normal text-sabo-gray md:text-2xl lg:text-[54px]">
                            {t('marketing.adPreview.subheading')}
                        </p>
                    </div>
                )}

                {/*
                  Figma: yellow slab left + 2×2 offers + shipment overlapping right.
                  dir=ltr locks visual order to Figma regardless of page RTL.
                */}
                <div
                    dir="ltr"
                    className="relative mx-auto mt-10 w-full max-w-[1310px]"
                >
                    <div
                        aria-hidden
                        className="pointer-events-none absolute inset-y-3 -left-3 hidden rounded-sabo-panel bg-sabo-yellow lg:block lg:w-[min(100%,96%)] xl:-left-6 xl:w-[min(1259px,88%)]"
                    />

                    <div className="relative z-10 flex flex-col items-stretch gap-5 lg:flex-row lg:items-center lg:gap-6 xl:gap-7">
                        <div className="relative order-2 min-w-0 flex-1 lg:order-1">
                            <div
                                aria-hidden
                                className="pointer-events-none absolute inset-0 -z-10 rounded-sabo-panel bg-sabo-yellow lg:hidden"
                            />
                            <div className="grid grid-cols-1 gap-5 p-3 sm:grid-cols-2 sm:gap-6 sm:p-4 lg:gap-7 lg:p-0 xl:gap-7">
                                {offers.map((offer) => (
                                    <OfferCard
                                        key={offer.name}
                                        offer={offer}
                                        lowestPriceLabel={t(
                                            'marketing.advertiserAdPreview.lowestPrice',
                                        )}
                                        pendingLabel={t(
                                            'marketing.advertiserAdPreview.courierPending',
                                        )}
                                        etaLabel={t(
                                            'marketing.adPreview.etaLabel',
                                        )}
                                        capacityLabel={t(
                                            'marketing.adPreview.capacityLabel',
                                        )}
                                    />
                                ))}
                            </div>
                        </div>

                        <ShipmentCard className="order-1 mx-auto w-full max-w-[495px] shrink-0 lg:order-2 lg:mx-0 lg:w-[min(42%,495px)]" />
                    </div>
                </div>

                {advertiser && closing ? (
                    <p className="mx-auto mt-8 max-w-[640px] text-center text-lg font-medium text-sabo-dark md:text-2xl">
                        {closing}
                    </p>
                ) : null}
            </div>
        </section>
    );
}

function ShipmentCard({ className }: { className?: string }) {
    return (
        <article
            dir="rtl"
            className={cn(
                'overflow-hidden rounded-sabo-card bg-white',
                SHADOW,
                className,
            )}
        >
            <div className="relative p-3 pb-0">
                <img
                    src="/images/marketing/ad-preview-map.png"
                    alt=""
                    className="h-56 w-full rounded-[22px] object-cover sm:h-[295px]"
                />
                <div
                    dir="ltr"
                    className="absolute inset-x-8 top-3 flex items-center justify-center gap-2 rounded-b-[15px] bg-white px-3 py-1 text-sm font-bold text-sabo-dark sm:text-xl"
                >
                    <span>תל אביב</span>
                    <img
                        src="/images/marketing/ad-route.svg"
                        alt=""
                        className="h-2 w-14"
                    />
                    <span>חיפה</span>
                </div>
            </div>

            <div
                dir="ltr"
                className="flex items-end justify-between gap-3 px-5 pt-3 pb-5"
            >
                <div className="shrink-0 text-start">
                    <div className="mb-3 flex gap-2">
                        <img
                            src="/images/marketing/ad-icon-bike.svg"
                            alt=""
                            className="size-8"
                        />
                        <img
                            src="/images/marketing/ad-icon-car.svg"
                            alt=""
                            className="size-8"
                        />
                    </div>
                    <p className="text-4xl leading-none font-bold text-sabo-dark sm:text-[46px]">
                        <span className="text-[33px]">₪</span>
                        140
                    </p>
                </div>

                <div dir="rtl" className="min-w-0 text-end">
                    <p className="text-[13px] text-sabo-gray">#10482</p>
                    <h3 className="text-xl font-bold text-sabo-dark sm:text-[25px]">
                        משלוח בודד
                    </h3>
                    <ul className="mt-2 space-y-1.5 text-[15px] font-light text-sabo-gray sm:text-lg">
                        <li className="flex items-center justify-end gap-2">
                            <span>עד היום 18:00</span>
                            <img
                                src="/images/marketing/ad-icon-time.svg"
                                alt=""
                                className="size-4"
                            />
                        </li>
                        <li className="flex items-center justify-end gap-2">
                            <span>12 ק״ג</span>
                            <img
                                src="/images/marketing/ad-icon-weight.svg"
                                alt=""
                                className="size-5"
                            />
                        </li>
                        <li className="flex items-center justify-end gap-2">
                            <span>4 הצעות התקבלו</span>
                            <img
                                src="/images/marketing/ad-icon-offers.svg"
                                alt=""
                                className="size-5"
                            />
                        </li>
                    </ul>
                </div>
            </div>
        </article>
    );
}

function OfferCard({
    offer,
    etaLabel,
    capacityLabel,
    lowestPriceLabel,
    pendingLabel,
}: {
    offer: Offer;
    etaLabel: string;
    capacityLabel: string;
    lowestPriceLabel: string;
    pendingLabel: string;
}) {
    const badge = offer.courier_pending
        ? pendingLabel
        : offer.lowest_price
          ? lowestPriceLabel
          : null;

    return (
        <article
            dir="rtl"
            className={cn(
                'relative flex min-h-[262px] flex-col rounded-sabo-card bg-white p-3',
                SHADOW,
            )}
        >
            {badge ? (
                <span
                    className={cn(
                        'absolute -top-3 start-4 rounded-full px-3 py-1 text-xs font-bold',
                        offer.courier_pending
                            ? 'bg-sabo-surface-muted text-sabo-dark'
                            : 'bg-sabo-dark text-sabo-yellow',
                    )}
                >
                    {badge}
                </span>
            ) : null}
            <div className="flex items-start gap-3">
                <img
                    src={offer.photo_url ?? '/images/marketing/courier-portrait.jpg'}
                    alt=""
                    onError={(event) => {
                        const img = event.currentTarget;
                        if (img.dataset.fallbackApplied === '1') {
                            return;
                        }
                        img.dataset.fallbackApplied = '1';
                        img.src = '/images/marketing/courier-portrait.jpg';
                    }}
                    className="size-[75px] shrink-0 rounded-full object-cover"
                />
                <div className="min-w-0 pt-1">
                    <p className="text-[22px] leading-none font-bold text-sabo-dark">
                        {offer.name}
                    </p>
                    <div className="mt-2 flex flex-wrap items-center gap-2 text-[18px] leading-none text-black">
                        <span className="inline-flex items-center gap-1 font-bold text-sabo-dark">
                            <span>{offer.rating}</span>
                            <img
                                src="/images/marketing/offer-star.svg"
                                alt=""
                                className="h-[15px] w-[15px]"
                            />
                        </span>
                        <span className="h-4 w-px bg-black/40" aria-hidden />
                        <span className="font-light">{offer.trips}</span>
                    </div>
                </div>
            </div>

            <div className="my-3 h-px bg-black/15" />

            <div className="flex items-center justify-between gap-1">
                <img
                    src="/images/marketing/offer-vehicle.svg"
                    alt=""
                    className="h-[43px] w-[42px] shrink-0"
                />
                <span className="h-10 w-px bg-black/20" aria-hidden />
                <div className="text-center text-black">
                    <p className="text-[18px] leading-none font-medium">
                        {offer.weight}
                    </p>
                    <p className="mt-1 text-[8px] leading-none font-light">
                        {capacityLabel}
                    </p>
                </div>
                <span className="h-10 w-px bg-black/20" aria-hidden />
                <div className="text-center text-black">
                    <p className="leading-none font-medium">
                        <span className="text-[14px]">עד </span>
                        <span className="text-[18px]">{offer.eta}</span>
                    </p>
                    <p className="mt-1 text-[8px] leading-none font-light">
                        {etaLabel}
                    </p>
                </div>
            </div>

            <div className="mt-auto flex h-[58px] items-center justify-between rounded-full bg-sabo-dark ps-4 pe-1.5 text-white">
                <p className="leading-none font-bold">
                    <span className="text-[18px]">₪</span>
                    <span className="text-[25px]">{offer.price}</span>
                </p>
                <span className="flex size-11 items-center justify-center rounded-full bg-sabo-yellow">
                    <img
                        src="/images/marketing/offer-arrow.svg"
                        alt=""
                        className="h-[15px] w-[22px]"
                    />
                </span>
            </div>
        </article>
    );
}
