'use client';

import Link from 'next/link';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { useState } from 'react';
import { t } from '@/lib/i18n/he';

import { MarketingPillLink } from '@/components/marketing/marketing-header';
import { messages } from '@/lib/i18n/messages';
import {
    badgeForPeriod,
    displayPrice,
    pricingForPeriod,
    promoVisibleForPeriod,
} from '@/lib/package-pricing';
import { cn } from '@/lib/utils';
import type {
    MarketingAudience,
    MarketingAudienceChangeHandler,
    MarketingBillingPeriod,
    MarketingHomeRoutes,
    MarketingPackage,
    MarketingPackagePricing,
    MarketingPackagesSection,
    MarketingPromo,
} from '@/types/marketing';

/**
 * Figma ללא בחירה (87:4721) shows the courier package pair with אני שליח
 * highlighted. Customer packages appear only when audience === 'customer'.
 */
export function packagesForAudience(
    audience: MarketingAudience,
    courierPackages: MarketingPackage[],
    customerPackages: MarketingPackage[],
): MarketingPackage[] {
    const packages =
        audience === 'customer' ? customerPackages : courierPackages;

    // Figma: the featured plan sits on the physical left (first in the ltr grid).
    return [...packages].sort(
        (a, b) => Number(b.featured) - Number(a.featured),
    );
}

export function isPackagesCourierSelected(
    audience: MarketingAudience,
): boolean {
    return audience !== 'customer';
}

/** The חודשי/שנתי switch only appears once some visible package has a yearly price. */
export function hasYearlyPricing(packages: MarketingPackage[]): boolean {
    return packages.some((pkg) => {
        const { final } = displayPrice(pkg.pricing.yearly);

        return final != null || pkg.pricing.yearly.price_ils != null;
    });
}

function staticCourierFeatures(pkg: MarketingPackage): string[] {
    const included = messages.common.marketing.packages.included;

    return [...(pkg.featured ? included.courierPro : included.courierStarter)];
}


/** Figma pairs: featured plan gets the advanced art; basic gets the other. */
const PACKAGE_ILLUSTRATIONS = {
    courier: {
        featured: '/images/marketing/package-handtruck.png',
        basic: '/images/marketing/package-maproute.png',
    },
    customer: {
        featured: '/images/marketing/package-customer-advanced.png',
        basic: '/images/marketing/package-customer-basic.png',
    },
} as const;

export function packageIllustration(
    audience: MarketingAudience,
    pkg: Pick<MarketingPackage, 'featured'>,
): string | null {
    const set =
        PACKAGE_ILLUSTRATIONS[audience === 'customer' ? 'customer' : 'courier'];

    return pkg.featured ? set.featured : set.basic;
}

type MarketingPackagesProps = {
    audience: MarketingAudience;
    courierPackages: MarketingPackage[];
    customerPackages: MarketingPackage[];
    section: MarketingPackagesSection;
    promo?: MarketingPromo;
    /** Without it the courier landing page shows no courier/customer chips. */
    onAudienceChange?: MarketingAudienceChangeHandler;
    /** Standalone pages (/esek): the compare link navigates instead of swapping plans. */
    compareHref?: string;
    routes: MarketingHomeRoutes;
};

export function MarketingPackages({
    audience,
    courierPackages,
    customerPackages,
    section,
    promo,
    onAudienceChange,
    compareHref,
    routes,
}: MarketingPackagesProps) {
    const reduceMotion = useReducedMotion();
    const [period, setPeriod] = useState<MarketingBillingPeriod>(
        section.default_period,
    );
    const packages = packagesForAudience(
        audience,
        courierPackages,
        customerPackages,
    );
    const courierSelected = isPackagesCourierSelected(audience);
    const ctaHref = courierSelected
        ? routes.registerCourier
        : routes.registerBusiness;
    const showPromo = promoVisibleForPeriod(promo, period);

    return (
        <section
            id="prices"
            className="relative overflow-hidden bg-white px-4 py-16 md:px-8 md:py-24"
        >
            <img
                src="/images/marketing/package-motion-bars-left.svg"
                alt=""
                width={218}
                height={232}
                className="pointer-events-none absolute top-0 left-[max(0px,calc(50%-640px))] hidden h-auto w-[min(18vw,180px)] lg:block"
            />
            <img
                src="/images/marketing/package-motion-bars-right.svg"
                alt=""
                width={218}
                height={232}
                className="pointer-events-none absolute top-0 right-[max(0px,calc(50%-640px))] hidden h-auto w-[min(18vw,180px)] lg:block"
            />

            <div className="relative mx-auto w-full max-w-[1400px]">
                <div className="relative mx-auto max-w-[720px] text-center">
                    <h2 className="relative z-10 font-marketing text-3xl font-extrabold text-sabo-dark sm:text-5xl lg:text-[80px] lg:leading-none">
                        {section.heading}
                    </h2>
                    <p className="relative z-10 mt-2 text-lg text-sabo-dark md:text-2xl lg:text-[54px] lg:leading-none">
                        {section.subheading}
                    </p>
                </div>

                {/* Figma ללא בחירה has the chips; לקוח / שליח swap them for the compare link under the cards. */}
                {audience === 'none' && onAudienceChange ? (
                    <div
                        dir="ltr"
                        className="mx-auto mt-8 flex w-full max-w-[595px] items-center justify-center gap-2 rounded-full border border-sabo-border bg-white p-3 shadow-sabo-card"
                    >
                        <AudienceChip
                            active={courierSelected}
                            onClick={(source) =>
                                onAudienceChange('courier', source)
                            }
                        >
                            {t('marketing.hero.iAmCourier')}
                        </AudienceChip>
                        <AudienceChip
                            active={!courierSelected}
                            onClick={(source) =>
                                onAudienceChange('customer', source)
                            }
                        >
                            {t('marketing.hero.iAmCustomer')}
                        </AudienceChip>
                    </div>
                ) : null}

                {hasYearlyPricing(packages) ? (
                    <BillingSwitch
                        period={period}
                        onChange={setPeriod}
                        monthlyLabel={section.monthly_label}
                        yearlyLabel={section.yearly_label}
                    />
                ) : null}

                {showPromo && promo ? (
                    <div className="mx-auto mt-6 max-w-[720px] rounded-[22px] bg-sabo-yellow px-5 py-4 text-center text-sabo-dark shadow-sabo-card">
                        <p className="text-lg font-bold md:text-2xl">
                            {promo.title}
                        </p>
                        {promo.subtitle ? (
                            <p className="mt-1 text-sm font-light md:text-lg">
                                {promo.subtitle}
                            </p>
                        ) : null}
                    </div>
                ) : null}

                <AnimatePresence mode="popLayout" initial={false}>
                    <motion.div
                        key={courierSelected ? 'courier' : 'customer'}
                        layout
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        transition={{ duration: reduceMotion ? 0 : 0.28 }}
                        dir="ltr"
                        className={cn(
                            'mt-10 grid gap-5 lg:mt-[73px]',
                            packages.length === 1
                                ? 'mx-auto max-w-[660px] lg:grid-cols-1'
                                : 'lg:grid-cols-2',
                        )}
                    >
                        {packages.length === 0 ? (
                            <p className="col-span-full text-center text-sabo-gray">
                                {t('marketing.packages.empty')}
                            </p>
                        ) : (
                            packages.map((pkg) => (
                                <PackageCard
                                    key={`${courierSelected ? 'courier' : 'customer'}-${pkg.title}`}
                                    pkg={pkg}
                                    pricing={pricingForPeriod(pkg, period)}
                                    badge={badgeForPeriod(
                                        pkg,
                                        pricingForPeriod(pkg, period),
                                        period,
                                    )}
                                    features={
                                        courierSelected
                                            ? staticCourierFeatures(pkg)
                                            : pkg.features
                                    }
                                    illustration={packageIllustration(
                                        audience,
                                        pkg,
                                    )}
                                    closeMarksOnFree={audience === 'customer'}
                                    ctaHref={ctaHref}
                                    chooseLabel={t('marketing.packages.choose')}
                                    vatNote={section.vat_note}
                                />
                            ))
                        )}
                    </motion.div>
                </AnimatePresence>

                {compareHref ? (
                    <Link
                        href={compareHref}
                        className="mx-auto mt-10 flex w-fit items-center gap-[18px] text-2xl font-light text-sabo-dark hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark lg:mt-[49px] lg:text-[31.73px]"
                    >
                        <span>
                            {courierSelected
                                ? t('marketing.packages.compareCustomer')
                                : t('marketing.packages.compareCourier')}
                        </span>
                        <img
                            src="/images/marketing/compare-arrow.svg"
                            alt=""
                            width={141.5}
                            height={14.7}
                            className="w-[100px] lg:w-[141.5px]"
                        />
                    </Link>
                ) : null}

                {audience !== 'none' && onAudienceChange ? (
                    <button
                        type="button"
                        data-audience-scroll-anchor=""
                        onClick={(event) =>
                            onAudienceChange(
                                courierSelected ? 'customer' : 'courier',
                                event.currentTarget,
                            )
                        }
                        className="mx-auto mt-10 flex items-center gap-[18px] text-2xl font-light text-sabo-dark hover:underline lg:mt-[49px] lg:text-[31.73px]"
                    >
                        <span>
                            {courierSelected
                                ? t('marketing.packages.compareCustomer')
                                : t('marketing.packages.compareCourier')}
                        </span>
                        <img
                            src="/images/marketing/compare-arrow.svg"
                            alt=""
                            width={141.5}
                            height={14.7}
                            className="w-[100px] lg:w-[141.5px]"
                        />
                    </button>
                ) : null}
            </div>
        </section>
    );
}

function AudienceChip({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: (source: HTMLElement) => void;
    children: string;
}) {
    return (
        <button
            type="button"
            data-audience-scroll-anchor=""
            onClick={(event) => onClick(event.currentTarget)}
            className={
                active
                    ? 'min-w-[140px] flex-1 rounded-full bg-sabo-yellow px-6 py-4 text-lg font-medium text-sabo-black sm:min-w-[220px]'
                    : 'min-w-[140px] flex-1 rounded-full px-6 py-4 text-lg font-medium text-sabo-black hover:bg-sabo-surface-muted sm:min-w-[220px]'
            }
        >
            {children}
        </button>
    );
}

/** Figma card-אני לקוח (532:1575): pill with the active period in yellow. */
function BillingSwitch({
    period,
    onChange,
    monthlyLabel,
    yearlyLabel,
}: {
    period: MarketingBillingPeriod;
    onChange: (period: MarketingBillingPeriod) => void;
    monthlyLabel: string;
    yearlyLabel: string;
}) {
    const options: Array<[MarketingBillingPeriod, string]> = [
        ['yearly', yearlyLabel],
        ['monthly', monthlyLabel],
    ];

    return (
        <div
            dir="ltr"
            role="group"
            className="mx-auto mt-8 flex h-16 w-full max-w-[405px] items-center gap-2 rounded-full border border-sabo-border bg-sabo-surface-muted p-2 md:h-[109px] md:p-[10px]"
        >
            {options.map(([value, label]) => (
                <button
                    key={value}
                    type="button"
                    aria-pressed={period === value}
                    onClick={() => onChange(value)}
                    className={cn(
                        'h-full flex-1 rounded-full text-xl font-bold transition-colors md:text-[31px]',
                        period === value
                            ? 'bg-sabo-yellow text-sabo-black'
                            : 'text-sabo-gray hover:text-sabo-black',
                    )}
                >
                    {label}
                </button>
            ))}
        </div>
    );
}

function PackageCard({
    pkg,
    pricing,
    badge,
    features: featureLines,
    illustration,
    closeMarksOnFree,
    ctaHref,
    chooseLabel,
    vatNote,
}: {
    pkg: MarketingPackage;
    pricing: MarketingPackagePricing;
    badge: string;
    features: string[];
    illustration: string | null;
    closeMarksOnFree: boolean;
    ctaHref: string;
    chooseLabel: string;
    vatNote: string;
}) {
    const { final, original } = displayPrice(pricing);
    // 0 ILS is the free plan seed; null means unset for the period.
    const freePlan = final == null || final === 0;
    const features = featureLines.map((feature, index) => ({
        text: feature,
        // Figma 463:1651: 3-feature free customer plan keeps all yellow checks.
        // Close marks only appear when a free customer plan lists more than 3 comparison rows.
        positive:
            !(freePlan && closeMarksOnFree && featureLines.length > 3) ||
            index < 3,
    }));

    return (
        <article
            className={cn(
                'relative overflow-hidden rounded-[36px] bg-white p-5 shadow-[0_0_6px_rgba(0,0,0,0.25)] sm:p-6',
                pkg.featured
                    ? 'border-[3px] border-sabo-yellow pt-14 sm:pt-16'
                    : 'border border-transparent',
            )}
        >
            {pkg.featured && badge ? (
                <span className="absolute top-0 left-4 z-20 rounded-b-[22px] bg-sabo-yellow px-8 py-3 text-base font-medium text-sabo-dark sm:left-5 sm:px-10 sm:text-lg">
                    {badge}
                </span>
            ) : null}

            <div
                className={cn(
                    'flex flex-col gap-5',
                    illustration
                        ? 'lg:flex-row lg:items-stretch lg:gap-3'
                        : 'items-center text-center',
                )}
            >
                {illustration ? (
                    <div className="relative mx-auto w-full max-w-[220px] shrink-0 self-end lg:mx-0 lg:max-w-[240px] lg:self-end">
                        <img
                            src={illustration}
                            alt=""
                            className="h-auto w-full object-contain object-bottom"
                        />
                    </div>
                ) : null}

                <div
                    className={cn(
                        'flex min-w-0 flex-1 flex-col',
                        illustration ? 'text-end' : 'items-center text-center',
                    )}
                    dir="rtl"
                >
                    <h3 className="text-2xl font-bold text-sabo-dark md:text-[42px] md:leading-tight">
                        {pkg.title}
                    </h3>
                    {pkg.subtitle ? (
                        <p className="mt-1 text-base font-light text-sabo-dark md:text-[27px] md:leading-tight">
                            {pkg.subtitle}
                        </p>
                    ) : null}

                    <ul className="mt-5 w-full space-y-3.5 rounded-[22px] bg-sabo-cream px-4 py-5 sm:px-5">
                        {features.map(({ text, positive }) => (
                            <li
                                key={text}
                                dir="ltr"
                                className="flex w-full items-center justify-end gap-3"
                            >
                                <span className="text-end text-base leading-tight font-light text-sabo-dark md:text-[24px]">
                                    {text}
                                </span>
                                <img
                                    src={
                                        positive
                                            ? '/images/marketing/package-check.svg'
                                            : '/images/marketing/package-close.svg'
                                    }
                                    alt=""
                                    width={32}
                                    height={32}
                                    className="size-7 shrink-0 sm:size-8"
                                />
                            </li>
                        ))}
                    </ul>

                    {pkg.details_label && pkg.details_url ? (
                        <a
                            href={pkg.details_url}
                            className="mt-4 self-center rounded-full bg-[#f3f4f5] px-6 py-2 text-base font-medium text-sabo-dark md:text-lg"
                        >
                            {pkg.details_label}
                        </a>
                    ) : null}

                    <div className="mt-6 flex flex-col items-center">
                        {!freePlan && final != null ? (
                            <>
                                <p className="text-sm font-bold text-sabo-gray md:text-[27px]">
                                    {pricing.period_label}
                                </p>
                                <p className="flex items-end justify-center gap-3 leading-none font-bold text-sabo-dark">
                                    {original != null ? (
                                        <span className="pb-2 text-2xl text-sabo-gray line-through md:text-[36px]">
                                            ₪{original.toLocaleString('he-IL')}
                                        </span>
                                    ) : null}
                                    <span>
                                        <span className="text-3xl md:text-[43px]">
                                            ₪
                                        </span>
                                        <span className="text-5xl md:text-[79px]">
                                            {final.toLocaleString('he-IL')}
                                        </span>
                                    </span>
                                </p>
                                <p className="mt-1 text-sm text-sabo-gray md:text-lg">
                                    {vatNote}
                                </p>
                                {pricing.price_note ? (
                                    <p className="text-sm text-sabo-gray md:text-lg">
                                        {pricing.price_note}
                                    </p>
                                ) : null}
                            </>
                        ) : (
                            <>
                                <p className="text-4xl leading-none font-bold text-sabo-dark md:text-[73px]">
                                    {pricing.period_label || 'ללא דמי מנוי'}
                                </p>
                                {pricing.price_note ? (
                                    <p className="mt-2 text-sm font-light text-sabo-dark md:text-lg">
                                        {pricing.price_note}
                                    </p>
                                ) : null}
                            </>
                        )}
                    </div>

                    <MarketingPillLink
                        href={ctaHref}
                        className="mt-6 w-full max-w-[312px] self-center px-6 py-5 text-lg md:text-[29px]"
                    >
                        {pkg.cta_label || chooseLabel}
                    </MarketingPillLink>
                </div>
            </div>
        </article>
    );
}
