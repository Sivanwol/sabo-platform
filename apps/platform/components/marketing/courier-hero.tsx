import { t } from '@/lib/i18n/he';

import { MarketingPillLink } from '@/components/marketing/marketing-header';
import type { MarketingHomeRoutes } from '@/types/marketing';

/** ponytail: advertiser art is not in the repo yet, so /esek reuses the courier box art. */
const HERO_IMAGE = '/images/marketing/courier/hero.png';

/**
 * Figma שליח section-hero (418:488) and מפרסם section-hero: clean box art,
 * centered copy, one CTA. The advertiser variant swaps copy and the sign-up target.
 */
export function CourierHero({
    routes,
    variant = 'courier',
}: {
    routes: MarketingHomeRoutes;
    variant?: 'courier' | 'advertiser';
}) {
    const advertiser = variant === 'advertiser';
    const copyKey = advertiser
        ? 'marketing.advertiserHero'
        : 'marketing.courierHero';
    const subtitle = advertiser ? '' : t(`${copyKey}.subtitle`);

    return (
        <section
            id="top"
            className="relative isolate overflow-hidden bg-white px-4 pt-32 pb-20 text-center text-sabo-black md:px-8 md:pt-44 lg:min-h-[906px] lg:pt-[190px]"
        >
            <img
                src={HERO_IMAGE}
                alt=""
                aria-hidden
                width={1838}
                height={856}
                className="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-[95%] w-full object-cover object-center"
            />

            <div className="mx-auto flex w-full max-w-[903px] flex-col items-center">
                <h1 className="font-marketing text-5xl leading-none font-extrabold whitespace-pre-line sm:text-6xl lg:text-[95px]">
                    {t(`${copyKey}.title`)}
                </h1>
                {subtitle ? (
                    <p className="mt-2 font-marketing text-2xl font-normal sm:text-3xl lg:text-[54px] lg:leading-none">
                        {subtitle}
                    </p>
                ) : null}
                <p className="mt-4 max-w-[594px] text-base leading-[120.5%] font-light text-sabo-black/90 md:text-lg lg:text-[22px]">
                    {t(`${copyKey}.body`)}
                </p>

                <MarketingPillLink
                    href={
                        advertiser ? routes.registerBusiness : routes.registerCourier
                    }
                    className="mt-8 min-w-[217px] bg-sabo-green-deep px-8 py-[18px] text-white hover:bg-sabo-black"
                >
                    {advertiser
                        ? t('marketing.advertiserHero.cta')
                        : t('marketing.cta.registerCourier')}
                </MarketingPillLink>

                <p className="mt-16 text-sm font-light text-sabo-black lg:mt-[62px]">
                    {t(`${copyKey}.footnote`)}
                </p>
            </div>
        </section>
    );
}
