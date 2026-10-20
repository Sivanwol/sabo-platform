'use client';

import { motion, useReducedMotion } from 'motion/react';
import { useState } from 'react';
import { t } from '@/lib/i18n/he';

import { MarketingPillLink } from '@/components/marketing/marketing-header';
import { Button } from '@/components/ui/button';
import { CityCombobox } from '@/components/ui/city-combobox';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { priceCalculatorSchema } from '@/lib/marketing/price-calculator-schema';
import type { ShipmentType } from '@/lib/marketing/price-calculator-schema';
import { cn } from '@/lib/utils';
import type {
    MarketingAudience,
    MarketingHomePayload,
    MarketingHomeRoutes,
    MarketingPackage,
} from '@/types/marketing';

type MarketingCalculatorProps = {
    audience: MarketingAudience;
    payload: MarketingHomePayload;
    routes: MarketingHomeRoutes;
    loading?: boolean;
};

const SHIPMENT_TYPES = ['envelope', 'package', 'large'] as const;

const FEATURES = [
    {
        key: 'offers',
        icon: (
            <img
                src="/images/marketing/calc-icon-offers.svg"
                alt=""
                className="size-5"
            />
        ),
    },
    {
        key: 'today',
        icon: (
            <span className="flex size-6 items-center justify-center rounded-full bg-sabo-yellow">
                <img
                    src="/images/marketing/calc-icon-clock.svg"
                    alt=""
                    className="size-3.5"
                />
            </span>
        ),
    },
    {
        key: 'rated',
        icon: (
            <span className="flex size-6 items-center justify-center rounded-full bg-sabo-red">
                <img
                    src="/images/marketing/calc-icon-shield.svg"
                    alt=""
                    className="size-3.5"
                />
            </span>
        ),
    },
] as const;

export function MarketingCalculator({
    audience,
    payload,
    routes,
    loading = false,
}: MarketingCalculatorProps) {
    
    const reduceMotion = useReducedMotion();
    const [pickupCityId, setPickupCityId] = useState('');
    const [dropoffCityId, setDropoffCityId] = useState('');
    const [shipmentType, setShipmentType] = useState<ShipmentType | ''>('');
    const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
    const [revealed, setRevealed] = useState(false);

    const packages: MarketingPackage[] =
        audience === 'courier'
            ? payload.packages.courier
            : payload.packages.customer;

    const recommendation = payload.packages.recommendation;

    const checkPrice = () => {
        const parsed = priceCalculatorSchema.safeParse({
            pickupCityId: Number(pickupCityId),
            dropoffCityId: Number(dropoffCityId),
            shipmentType,
        });

        if (!parsed.success) {
            const next: Record<string, string> = {};

            for (const issue of parsed.error.issues) {
                const key = String(issue.path[0] ?? 'form');
                const code = issue.message;
                next[key] = t(`marketing.calculator.errors.${code}`) || code;
            }

            setFieldErrors(next);
            setRevealed(false);

            return;
        }

        setFieldErrors({});
        setRevealed(true);
    };

    return (
        <section
            id="calculator"
            className="bg-sabo-dark px-4 py-16 text-white md:px-8 md:py-24"
        >
            <div className="mx-auto grid w-full max-w-[1332px] items-center gap-10 lg:grid-cols-2 lg:gap-16">
                <div className="text-center lg:text-end">
                    <h2 className="font-marketing text-4xl leading-none font-extrabold text-white sm:text-5xl lg:text-[80px]">
                        {t('marketing.calculator.heading')}
                    </h2>
                    <p className="mt-4 text-lg leading-[120.5%] font-light text-white/80 md:text-2xl lg:text-[35px]">
                        {t('marketing.calculator.subheading')}
                    </p>
                    <ul className="mt-8 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 lg:justify-end">
                        {FEATURES.map((feature) => (
                            <li
                                key={feature.key}
                                className="flex items-center gap-2 text-sm font-light text-white md:text-base"
                            >
                                <span>
                                    {t(
                                        `marketing.calculator.features.${feature.key}`,
                                    )}
                                </span>
                                {feature.icon}
                            </li>
                        ))}
                    </ul>
                </div>

                <div className="relative">
                    <div className="rounded-sabo-panel bg-[#fcfcfd] p-6 pb-16 text-sabo-black sm:p-8 sm:pb-16">
                        <p className="text-end text-[35px] font-bold">
                            {t('marketing.calculator.title')}
                        </p>

                        <div className="mt-6 grid gap-4 sm:grid-cols-2">
                            <div className="space-y-2 text-end">
                                <Label className="text-sabo-gray">
                                    {t('marketing.calculator.pickupCity')}
                                </Label>
                                <CityCombobox
                                    cities={payload.cities}
                                    value={pickupCityId}
                                    onChange={setPickupCityId}
                                    placeholder={t(
                                        'marketing.calculator.pickupCity',
                                    )}
                                    error={fieldErrors.pickupCityId}
                                />
                            </div>
                            <div className="space-y-2 text-end">
                                <Label className="text-sabo-gray">
                                    {t('marketing.calculator.dropoffCity')}
                                </Label>
                                <CityCombobox
                                    cities={payload.cities}
                                    value={dropoffCityId}
                                    onChange={setDropoffCityId}
                                    placeholder={t(
                                        'marketing.calculator.dropoffCity',
                                    )}
                                    error={fieldErrors.dropoffCityId}
                                />
                            </div>
                        </div>

                        <p className="mt-5 text-end text-sm text-sabo-gray">
                            {t('marketing.calculator.shipmentType')}
                        </p>
                        <div className="mt-2 flex flex-wrap justify-end gap-3">
                            {SHIPMENT_TYPES.map((type) => (
                                <button
                                    key={type}
                                    type="button"
                                    aria-pressed={shipmentType === type}
                                    onClick={() => setShipmentType(type)}
                                    className={cn(
                                        'min-w-[140px] rounded-full px-5 py-4 text-base font-medium',
                                        shipmentType === type
                                            ? 'bg-sabo-yellow text-sabo-black'
                                            : 'bg-white text-sabo-black shadow-sabo-card',
                                    )}
                                >
                                    {t(`marketing.calculator.${type}`)}
                                </button>
                            ))}
                        </div>
                        {fieldErrors.shipmentType ? (
                            <p className="mt-2 text-end text-sm text-sabo-red">
                                {fieldErrors.shipmentType}
                            </p>
                        ) : null}

                        {loading ? (
                            <div className="mt-6 space-y-4">
                                <Skeleton className="h-8 w-2/3" />
                                <Skeleton className="h-24 w-full" />
                            </div>
                        ) : revealed ? (
                            <motion.div
                                initial={
                                    reduceMotion ? false : { opacity: 0, y: 8 }
                                }
                                animate={{ opacity: 1, y: 0 }}
                                transition={{
                                    duration: reduceMotion ? 0 : 0.28,
                                }}
                                className="mt-6 space-y-4 text-end"
                            >
                                <h3 className="text-2xl font-bold">
                                    {t('marketing.calculator.resultTitle')}
                                </h3>
                                <p className="text-base font-light text-sabo-gray">
                                    {recommendation.label ||
                                        t(
                                            'marketing.calculator.emptyRecommendation',
                                        )}
                                </p>
                                <p className="text-3xl font-bold">
                                    {formatRange(
                                        recommendation.min_ils,
                                        recommendation.max_ils,
                                    )}
                                </p>
                                {packages.length > 0 ? (
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        {packages.slice(0, 3).map((pkg) => (
                                            <div
                                                key={pkg.title}
                                                className="rounded-2xl bg-white px-3 py-3 text-center shadow-sabo-card-soft"
                                            >
                                                <p className="text-sm text-sabo-gray">
                                                    {pkg.title}
                                                </p>
                                                <p className="mt-1 text-xl font-bold">
                                                    {pkg.pricing.monthly
                                                        .price_ils != null
                                                        ? `₪${pkg.pricing.monthly.price_ils.toLocaleString('he-IL')}`
                                                        : '—'}
                                                </p>
                                            </div>
                                        ))}
                                    </div>
                                ) : null}
                                <div className="flex flex-wrap justify-end gap-3">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="rounded-full"
                                        onClick={() => setRevealed(false)}
                                    >
                                        {t('marketing.calculator.recalculate')}
                                    </Button>
                                    <MarketingPillLink
                                        href={
                                            audience === 'courier'
                                                ? routes.registerCourier
                                                : routes.registerBusiness
                                        }
                                        className="px-6 py-3 text-base"
                                    >
                                        {t(
                                            'marketing.calculator.publishShipment',
                                        )}
                                    </MarketingPillLink>
                                </div>
                            </motion.div>
                        ) : null}
                    </div>
                    <Button
                        type="button"
                        onClick={checkPrice}
                        className="absolute bottom-0 left-1/2 z-10 h-[62px] min-w-[217px] -translate-x-1/2 translate-y-1/2 rounded-full bg-sabo-yellow text-xl font-medium text-sabo-black hover:bg-sabo-black hover:text-white"
                    >
                        {t('marketing.calculator.checkPrice')}
                    </Button>
                </div>
            </div>
        </section>
    );
}

function formatRange(min: number | null, max: number | null): string {
    if (min == null && max == null) {
        return '—';
    }

    if (min != null && max != null) {
        return `₪${min.toLocaleString('he-IL')} – ₪${max.toLocaleString('he-IL')}`;
    }

    const value = min ?? max;

    return `₪${Number(value).toLocaleString('he-IL')}`;
}
