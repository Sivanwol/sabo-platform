import { t } from '@/lib/i18n/he';

import type { MarketingAudience } from '@/types/marketing';

/** Figma ללא בחירה and שליח show the band; לקוח replaces it with ship types. */
export function shouldShowMarketingCourierBenefits(
    audience: MarketingAudience,
): boolean {
    return audience !== 'customer';
}

const BENEFIT_IMAGES = [
    '/images/marketing/benefit-1.png',
    '/images/marketing/benefit-6.png',
    '/images/marketing/benefit-5.png',
    '/images/marketing/benefit-2.png',
    '/images/marketing/benefit-4.png',
    '/images/marketing/benefit-3.png',
] as const;

type MarketingCourierBenefitsProps = {
    /** `landing` is the Figma courier page (220:3): its own wording and card order. */
    variant?: 'home' | 'landing';
};

export function MarketingCourierBenefits({
    variant = 'home',
}: MarketingCourierBenefitsProps) {
    

    const homeBenefits = [
        {
            title: t('marketing.courierBenefits.items.noCut.title'),
            body: t('marketing.courierBenefits.items.noCut.body'),
            image: BENEFIT_IMAGES[0],
        },
        {
            title: t('marketing.courierBenefits.items.matchedAds.title'),
            body: t('marketing.courierBenefits.items.matchedAds.body'),
            image: BENEFIT_IMAGES[1],
        },
        {
            title: t('marketing.courierBenefits.items.phone.title'),
            body: t('marketing.courierBenefits.items.phone.body'),
            image: BENEFIT_IMAGES[2],
        },
        {
            title: t('marketing.courierBenefits.items.freeBids.title'),
            body: t('marketing.courierBenefits.items.freeBids.body'),
            image: BENEFIT_IMAGES[3],
        },
        {
            title: t('marketing.courierBenefits.items.recurring.title'),
            body: t('marketing.courierBenefits.items.recurring.body'),
            image: BENEFIT_IMAGES[4],
        },
        {
            title: t('marketing.courierBenefits.items.inbound.title'),
            body: t('marketing.courierBenefits.items.inbound.body'),
            image: BENEFIT_IMAGES[5],
        },
    ];

    // Figma 418:484 reading order (right to left, row by row).
    const landingBenefits = [
        {
            title: t('marketing.courierLandingBenefits.items.noCut.title'),
            body: t('marketing.courierLandingBenefits.items.noCut.body'),
            image: BENEFIT_IMAGES[0],
        },
        {
            title: t('marketing.courierLandingBenefits.items.regular.title'),
            body: t('marketing.courierLandingBenefits.items.regular.body'),
            image: BENEFIT_IMAGES[1],
        },
        {
            title: t('marketing.courierLandingBenefits.items.matched.title'),
            body: t('marketing.courierLandingBenefits.items.matched.body'),
            image: BENEFIT_IMAGES[2],
        },
        {
            title: t('marketing.courierLandingBenefits.items.tech.title'),
            body: t('marketing.courierLandingBenefits.items.tech.body'),
            image: BENEFIT_IMAGES[3],
        },
        {
            title: t('marketing.courierLandingBenefits.items.direct.title'),
            body: t('marketing.courierLandingBenefits.items.direct.body'),
            image: BENEFIT_IMAGES[4],
        },
        {
            title: t('marketing.courierLandingBenefits.items.inbound.title'),
            body: t('marketing.courierLandingBenefits.items.inbound.body'),
            image: BENEFIT_IMAGES[5],
        },
    ];

    const landing = variant === 'landing';
    const benefits = landing ? landingBenefits : homeBenefits;
    const footerNote = landing
        ? t('marketing.courierLandingBenefits.footerNote')
        : t('marketing.courierBenefits.footerNote');

    return (
        <section className="relative overflow-hidden bg-white px-4 py-16 md:px-8 md:py-24">
            <div className="relative mx-auto w-full max-w-[1232px]">
                <div className="relative mx-auto max-w-[900px] text-center">
                    <img
                        src="/images/marketing/cta-burst.png"
                        alt=""
                        className="pointer-events-none absolute end-full top-1/2 hidden h-auto w-[min(28vw,220px)] -translate-y-1/2 opacity-90 lg:block"
                    />
                    <img
                        src="/images/marketing/cta-burst.png"
                        alt=""
                        className="pointer-events-none absolute start-full top-1/2 hidden h-auto w-[min(28vw,220px)] -translate-y-1/2 scale-x-[-1] opacity-90 lg:block"
                    />

                    <h2 className="font-marketing text-[clamp(2rem,5vw,5rem)] leading-none font-extrabold text-sabo-black">
                        {t('marketing.courierBenefits.heading')}
                    </h2>
                    <p className="mt-3 text-[clamp(1.125rem,2.5vw,3.375rem)] leading-tight font-normal text-sabo-black md:mt-4">
                        {t('marketing.courierBenefits.subheading')}
                    </p>
                </div>

                <div className="mt-10 grid gap-5 sm:mt-12 sm:grid-cols-2 sm:gap-x-8 sm:gap-y-6 md:gap-x-[34px] md:gap-y-[45px]">
                    {benefits.map((benefit) => (
                        <article
                            key={benefit.title}
                            className="flex min-h-[164px] items-center gap-3 rounded-sabo-card border border-black/5 bg-white py-4 ps-2 pe-5 text-start shadow-sabo-card sm:gap-4 sm:py-5 sm:pe-6"
                        >
                            <img
                                src={benefit.image}
                                alt=""
                                className="h-[7.5rem] w-[7.5rem] shrink-0 object-contain sm:h-[9rem] sm:w-[9rem] md:h-[10rem] md:w-[12.25rem]"
                            />
                            <div className="min-w-0 flex-1">
                                <h3 className="text-lg leading-tight font-bold text-sabo-dark md:text-[25px]">
                                    {benefit.title}
                                </h3>
                                <p className="mt-2 text-sm leading-[120.5%] font-light text-sabo-dark md:text-lg">
                                    {benefit.body}
                                </p>
                            </div>
                        </article>
                    ))}
                </div>

                {/* Figma Group 112: 1098×123; yellow 699×97 at y=0; end caps 357×74 at y=49 (195 / 204 peek) */}
                <div className="relative mx-auto mt-10 h-[81px] w-full max-w-[1098px] sm:mt-12 sm:h-[123px]">
                    <div
                        aria-hidden
                        className="absolute top-[39.837%] left-0 h-[60.163%] w-[32.513%] rounded-full bg-sabo-dark"
                    />
                    <div
                        aria-hidden
                        className="absolute top-[39.837%] right-0 h-[60.163%] w-[32.513%] rounded-full bg-sabo-red"
                    />
                    <p className="absolute top-0 left-[17.759%] z-10 flex h-[78.862%] w-[63.661%] items-center justify-center rounded-full bg-sabo-yellow px-4 text-center font-marketing text-[clamp(0.8rem,3.18vw,2.1875rem)] leading-none font-normal whitespace-nowrap text-sabo-dark">
                        {footerNote}
                    </p>
                </div>
            </div>
        </section>
    );
}
