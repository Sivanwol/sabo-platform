'use client';

import Link from 'next/link';
import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';
import type {
    MarketingAudience,
    MarketingAudienceChangeHandler,
    MarketingWorkDashboard as MarketingWorkDashboardData,
} from '@/types/marketing';

/** Customer chart mock — courier chart comes from work_dashboard. */
const MONTHLY_SHIPMENTS = [
    { monthKey: 'aug', value: 49 },
    { monthKey: 'jul', value: 70 },
    { monthKey: 'jun', value: 49 },
    { monthKey: 'mar', value: 70 },
    { monthKey: 'feb', value: 18 },
    { monthKey: 'dec', value: 70 },
] as const;

const NOTE_CLASS: Record<string, string> = {
    rating: 'text-sabo-positive',
    published: 'text-sabo-positive',
    active: 'text-sabo-gray',
    price: 'text-sabo-positive',
};

const BADGE_CLASS: Record<string, string> = {
    red: 'bg-sabo-red',
    dark: 'bg-sabo-dark',
    gray: 'bg-sabo-gray',
};

const PLOT_HEIGHT = 70;
const BAR_WIDTH = 31;
const BAR_GAP = 61;
const DESIGN_MAX = 70;
const AXIS_MAX = 150;
const AXIS_TICKS = [150, 100, 50, 0] as const;
const PLOT_X = 40;
const PLOT_TOP = 8;

type StatIconName = 'rating' | 'published' | 'active' | 'price';

/* RTL grid: first cell lands top-right — matches Figma LTR artboard. */
const CUSTOMER_STATS = [
    {
        labelKey: 'marketing.work.customer.ratingLabel',
        valueKey: 'marketing.work.customer.ratingValue',
        noteKey: 'marketing.work.customer.ratingNote',
        noteClassName: 'text-sabo-positive',
        icon: 'rating' as StatIconName,
    },
    {
        labelKey: 'marketing.work.customer.publishedLabel',
        valueKey: 'marketing.work.customer.publishedValue',
        noteKey: 'marketing.work.customer.publishedNote',
        noteClassName: 'text-sabo-positive',
        icon: 'published' as StatIconName,
    },
    {
        labelKey: 'marketing.work.customer.activeLabel',
        valueKey: 'marketing.work.customer.activeValue',
        noteKey: 'marketing.work.customer.activeNote',
        noteClassName: 'text-sabo-gray',
        icon: 'active' as StatIconName,
    },
    {
        labelKey: 'marketing.work.customer.priceLabel',
        valueKey: 'marketing.work.customer.priceValue',
        noteKey: 'marketing.work.customer.priceNote',
        noteClassName: 'text-sabo-positive',
        shekel: true,
        icon: 'price' as StatIconName,
    },
] as const;

const CUSTOMER_FEATURES = [
    {
        titleKey: 'marketing.work.payments.features.track.title',
        bodyKey: 'marketing.work.payments.features.track.body',
    },
    {
        titleKey: 'marketing.work.payments.features.requests.title',
        bodyKey: 'marketing.work.payments.features.requests.body',
    },
    {
        titleKey: 'marketing.work.payments.features.history.title',
        bodyKey: 'marketing.work.payments.features.history.body',
    },
    {
        titleKey: 'marketing.work.payments.features.summary.title',
        bodyKey: 'marketing.work.payments.features.summary.body',
    },
] as const;

const CUSTOMER_PAYMENTS = [
    {
        labelKey: 'marketing.work.payments.rows.haifa',
        id: '#20458',
        amount: '₪860.00',
        paid: true,
    },
    {
        labelKey: 'marketing.work.payments.rows.sharon',
        id: '#20458',
        amount: '₪650.00',
        paid: true,
    },
    {
        labelKey: 'marketing.work.payments.rows.ashdod',
        id: '#20458',
        amount: '₪1,860.00',
        paid: false,
    },
] as const;

const SECURITY_ITEMS = [
    {
        labelKey: 'marketing.work.security.encryption',
        icon: '/images/marketing/security-lock.svg',
        width: 35,
        height: 35,
    },
    {
        labelKey: 'marketing.work.security.backups',
        icon: '/images/marketing/security-cloud.svg',
        width: 45,
        height: 45,
    },
    {
        labelKey: 'marketing.work.security.privacy',
        icon: '/images/marketing/security-shield.svg',
        width: 37,
        height: 37,
    },
] as const;

type ResolvedStat = {
    key: string;
    label: string;
    value: string;
    note: string;
    noteClassName: string;
    shekel?: boolean;
    icon: StatIconName;
};

type MarketingWorkDashboardProps = {
    audience: MarketingAudience;
    /** Without it the courier landing page shows no audience chips (Figma 418:483). */
    onAudienceChange?: MarketingAudienceChangeHandler;
    courierHref?: string;
    workDashboard?: MarketingWorkDashboardData;
};

export function MarketingWorkDashboard({
    audience,
    onAudienceChange,
    courierHref,
    workDashboard,
}: MarketingWorkDashboardProps) {
    const reduceMotion = useReducedMotion();
    const isCourier = audience === 'courier';
    const stats: ResolvedStat[] = workDashboard
        ? workDashboard.stats.map((stat) => ({
              key: stat.key,
              label: stat.label,
              value: stat.value,
              note: stat.note,
              noteClassName: NOTE_CLASS[stat.key] ?? 'text-sabo-gray',
              shekel: stat.shekel,
              icon: stat.key,
          }))
        : CUSTOMER_STATS.map((stat) => ({
              key: stat.labelKey,
              label: t(stat.labelKey),
              value: t(stat.valueKey),
              note: t(stat.noteKey),
              noteClassName: stat.noteClassName,
              shekel: 'shekel' in stat ? stat.shekel : undefined,
              icon: stat.icon,
          }));
    const chartTitle = workDashboard
        ? workDashboard.monthly_chart.title
        : t(
              isCourier
                  ? 'marketing.work.courier.chartTitle'
                  : 'marketing.work.customer.chartTitle',
          );
    const chartPoints = workDashboard
        ? workDashboard.monthly_chart.points.map((point) => ({
              monthKey: point.month_key,
              value: point.value,
          }))
        : MONTHLY_SHIPMENTS.map((point) => ({
              monthKey: point.monthKey,
              value: point.value,
          }));

    return (
        <section className="overflow-hidden bg-sabo-dark px-4 py-16 text-white md:px-8 md:py-24">
            <div className="mx-auto w-full max-w-[1400px]">
                <div className="relative mx-auto max-w-[720px] text-center">
                    <img
                        src="/images/marketing/work-motion-bars.svg"
                        alt=""
                        width={322}
                        height={113}
                        className="pointer-events-none absolute end-full top-1/2 hidden h-auto w-[min(28vw,200px)] -translate-y-1/2 opacity-95 lg:block"
                    />
                    <img
                        src="/images/marketing/work-motion-bars.svg"
                        alt=""
                        width={322}
                        height={113}
                        className="pointer-events-none absolute start-full top-1/2 hidden h-auto w-[min(28vw,200px)] -translate-y-1/2 scale-x-[-1] opacity-95 lg:block"
                    />
                    <h2 className="relative z-10 font-marketing text-3xl font-extrabold sm:text-5xl lg:text-[80px] lg:leading-none">
                        {t('marketing.work.heading')}
                    </h2>
                    <p className="relative z-10 mt-2 text-lg text-white/90 md:text-2xl lg:text-[54px] lg:leading-none">
                        {t('marketing.work.subheading')}
                    </p>
                </div>

                {onAudienceChange ? (
                    <div
                        dir="ltr"
                        className="mx-auto mt-8 flex w-full max-w-[595px] items-center justify-center gap-2 rounded-full bg-white p-3 shadow-sabo-card"
                    >
                        <AudienceChip
                            active={audience === 'courier'}
                            href={courierHref}
                            onClick={(source) =>
                                onAudienceChange('courier', source)
                            }
                        >
                            {t('marketing.hero.iAmCourier')}
                        </AudienceChip>
                        <AudienceChip
                            active={audience !== 'courier'}
                            onClick={(source) =>
                                onAudienceChange('customer', source)
                            }
                        >
                            {t('marketing.hero.iAmCustomer')}
                        </AudienceChip>
                    </div>
                ) : null}

                <AnimatePresence mode="popLayout" initial={false}>
                    <motion.div
                        key={isCourier ? 'courier' : 'customer'}
                        layout
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        transition={{ duration: reduceMotion ? 0 : 0.28 }}
                        className="mt-10 grid gap-5 lg:grid-cols-2"
                        dir="ltr"
                    >
                        <StatsCard
                            title={t('marketing.work.statsTitle')}
                            subtitle={t('marketing.work.statsSubtitle')}
                            stats={stats}
                            chartTitle={chartTitle}
                            chartPoints={chartPoints}
                        />
                        {isCourier ? (
                            <CourierJobsCard workDashboard={workDashboard} />
                        ) : (
                            <PaymentsCard />
                        )}
                    </motion.div>
                </AnimatePresence>

                <div
                    dir="rtl"
                    className="mt-5 flex flex-col items-center justify-between gap-5 rounded-[28px] bg-white px-6 py-5 text-sabo-black sm:flex-row sm:px-10"
                >
                    <p className="text-center text-lg font-bold sm:text-end sm:text-2xl">
                        {t('marketing.work.security.title')}
                    </p>
                    <ul className="flex flex-wrap items-center justify-center gap-x-6 gap-y-3 sm:justify-end">
                        {SECURITY_ITEMS.map((item, index) => (
                            <li
                                key={item.labelKey}
                                className="flex items-center gap-3"
                            >
                                {index > 0 ? (
                                    <span
                                        aria-hidden
                                        className="ms-1 hidden h-5 w-px bg-sabo-red sm:block"
                                    />
                                ) : null}
                                <span className="text-sm font-medium sm:text-lg">
                                    {t(item.labelKey)}
                                </span>
                                <img
                                    src={item.icon}
                                    alt=""
                                    width={item.width}
                                    height={item.height}
                                    className="shrink-0"
                                />
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </section>
    );
}

function AudienceChip({
    active,
    onClick,
    href,
    children,
}: {
    active: boolean;
    onClick?: (source: HTMLElement) => void;
    href?: string;
    children: string;
}) {
    const className = active
        ? 'min-w-[140px] flex-1 rounded-full bg-sabo-yellow px-6 py-4 text-center text-lg font-medium text-sabo-black sm:min-w-[220px]'
        : 'min-w-[140px] flex-1 rounded-full px-6 py-4 text-center text-lg font-medium text-sabo-black hover:bg-sabo-surface-muted sm:min-w-[220px]';

    if (href) {
        return (
            <Link href={href} data-audience-scroll-anchor="" className={className}>
                {children}
            </Link>
        );
    }

    return (
        <button
            type="button"
            data-audience-scroll-anchor=""
            onClick={
                onClick
                    ? (event) => onClick(event.currentTarget)
                    : undefined
            }
            className={className}
        >
            {children}
        </button>
    );
}

function StatsCard({
    title,
    subtitle,
    stats,
    chartTitle,
    chartPoints,
}: {
    title: string;
    subtitle: string;
    stats: ResolvedStat[];
    chartTitle: string;
    chartPoints: Array<{ monthKey: string; value: number }>;
}) {
    return (
        <article
            dir="rtl"
            className="rounded-[38px] bg-white px-[30px] py-6 text-end text-sabo-dark shadow-[0_0_4px_rgba(0,0,0,0.25)]"
        >
            <div className="flex items-center gap-4">
                <div className="relative h-[111px] w-[111px] shrink-0">
                    <img
                        src="/images/marketing/stat-header-circle.svg"
                        alt=""
                        width={111}
                        height={111}
                    />
                    <img
                        src="/images/marketing/stat-header-chart.svg"
                        alt=""
                        width={45.5}
                        height={52.5}
                        className="absolute top-[26px] left-[34px]"
                    />
                </div>
                <div>
                    <h3 className="font-marketing text-[32px] leading-none font-bold">
                        {title}
                    </h3>
                    <p className="mt-1 text-xl font-light">{subtitle}</p>
                </div>
            </div>

            <div className="mt-5 grid grid-cols-2 gap-x-[25px] gap-y-4">
                {stats.map((stat) => (
                    <Stat
                        key={stat.key}
                        label={stat.label}
                        value={stat.value}
                        note={stat.note}
                        noteClassName={stat.noteClassName}
                        shekel={stat.shekel}
                        icon={stat.icon}
                    />
                ))}
            </div>

            <div className="mt-4 rounded-[15px] bg-white px-4 py-3 shadow-[0_0_4px_rgba(92,123,185,0.25)]">
                <p className="text-end text-[17px] font-bold">{chartTitle}</p>
                <MonthlyShipmentsChart title={chartTitle} points={chartPoints} />
            </div>
        </article>
    );
}

function PaymentsCard() {
    

    return (
        <article
            dir="rtl"
            className="rounded-[38px] bg-white px-[30px] py-6 text-end text-sabo-dark shadow-[0_0_4px_rgba(0,0,0,0.25)]"
        >
            <div className="flex items-center gap-4">
                <div className="relative flex h-[111px] w-[111px] shrink-0 items-center justify-center">
                    <img
                        src="/images/marketing/stat-header-circle.svg"
                        alt=""
                        width={111}
                        height={111}
                        className="absolute inset-0"
                    />
                    <img
                        src="/images/marketing/pay-header-card.svg"
                        alt=""
                        width={54}
                        height={40.5}
                        className="relative"
                    />
                </div>
                <div>
                    <h3 className="font-marketing text-[32px] leading-none font-bold">
                        {t('marketing.work.payments.title')}
                    </h3>
                    <p className="mt-1 text-xl font-light">
                        {t('marketing.work.payments.subtitle')}
                    </p>
                </div>
            </div>

            <div
                className="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto]"
                dir="ltr"
            >
                <div className="rounded-[18px] bg-[#f7f5ef] p-4 text-end shadow-[0_0_4px_rgba(92,123,185,0.15)]">
                    <p className="text-sm text-sabo-gray">
                        {t('marketing.work.payments.balanceLabel')}
                    </p>
                    <div className="mt-1 flex items-start justify-end gap-3">
                        <p
                            className="flex items-end gap-1 leading-none font-bold"
                            dir="ltr"
                        >
                            <span className="pb-1 text-xl">₪</span>
                            <span className="text-[32px] sm:text-[40px]">
                                {t('marketing.work.payments.balanceValue')}
                            </span>
                        </p>
                        <img
                            src="/images/marketing/pay-wallet.png"
                            alt=""
                            width={166}
                            height={163}
                            className="h-[110px] w-auto object-contain sm:h-[140px]"
                        />
                    </div>
                    <div className="mt-2 inline-flex items-center gap-2 rounded-[10px] bg-white px-3 py-2 shadow-sm">
                        <span className="rounded-full bg-sabo-red px-2 py-0.5 text-[10px] font-medium text-white">
                            {t('marketing.work.payments.unpaidBadge')}
                        </span>
                        <span className="text-xs font-medium">
                            {t('marketing.work.payments.pendingCount')}
                        </span>
                    </div>

                    <p className="mt-5 text-sm font-bold">
                        {t('marketing.work.payments.recentTitle')}
                    </p>
                    <ul className="mt-2 space-y-0 divide-y divide-[#e8e4d8] text-[11px]">
                        {CUSTOMER_PAYMENTS.map((row) => (
                            <li
                                key={`${row.labelKey}-${row.amount}`}
                                className="flex items-center justify-between gap-2 py-2"
                                dir="ltr"
                            >
                                <span className="font-medium text-sabo-dark">
                                    {row.amount}
                                </span>
                                <span
                                    className={
                                        row.paid
                                            ? 'rounded-full bg-sabo-positive px-2 py-0.5 text-[10px] font-medium text-white'
                                            : 'rounded-full bg-sabo-red px-2 py-0.5 text-[10px] font-medium text-white'
                                    }
                                >
                                    {row.paid
                                        ? t('marketing.work.payments.paid')
                                        : t('marketing.work.payments.unpaid')}
                                </span>
                                <span className="min-w-0 flex-1 truncate text-end text-sabo-dark">
                                    {t(row.labelKey)}
                                </span>
                                <span className="shrink-0 text-sabo-gray">
                                    {row.id}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>

                <ul
                    className="flex flex-col justify-center gap-5 py-2 text-end"
                    dir="rtl"
                >
                    {CUSTOMER_FEATURES.map((feature) => (
                        <li
                            key={feature.titleKey}
                            className="flex items-start gap-3"
                        >
                            <span
                                aria-hidden
                                className="mt-1 inline-block h-[53px] w-[5px] shrink-0 rounded-full bg-sabo-yellow"
                            />
                            <div>
                                <p className="text-base leading-tight font-bold sm:text-lg">
                                    {t(feature.titleKey)}
                                </p>
                                <p className="mt-1 text-sm text-sabo-gray">
                                    {t(feature.bodyKey)}
                                </p>
                            </div>
                        </li>
                    ))}
                </ul>
            </div>
        </article>
    );
}

function CourierJobsCard({
    workDashboard,
}: {
    workDashboard?: MarketingWorkDashboardData;
}) {
    const job = workDashboard?.available_job;
    const upcoming = workDashboard?.upcoming_jobs ?? [];

    return (
        <article
            dir="rtl"
            className="rounded-[38px] bg-white px-[27px] pt-5 pb-7 text-end text-sabo-dark shadow-[0_0_4px_rgba(0,0,0,0.25)]"
        >
            <div className="flex items-center gap-4">
                <div className="relative flex h-[111px] w-[111px] shrink-0 items-center justify-center">
                    <img
                        src="/images/marketing/stat-header-circle.svg"
                        alt=""
                        width={111}
                        height={111}
                        className="absolute inset-0"
                    />
                    <img
                        src="/images/marketing/job-header-box.svg"
                        alt=""
                        width={50}
                        height={50}
                        className="relative"
                    />
                </div>
                <div>
                    <h3 className="font-marketing text-[32px] leading-none font-bold">
                        {t('marketing.work.courierJobs.title')}
                    </h3>
                    <p className="mt-1 text-xl font-light">
                        {t('marketing.work.courierJobs.subtitle')}
                    </p>
                </div>
            </div>

            {job ? (
                <div className="relative mt-[35px] min-h-[181px] rounded-sabo-card bg-sabo-cream py-[21px] ps-[55px] pe-[42%]">
                    <img
                        src="/images/marketing/package-handtruck.png"
                        alt=""
                        className="pointer-events-none absolute bottom-[9px] left-0 w-[36%] max-w-[216px]"
                    />
                    <span
                        aria-hidden
                        className="absolute top-1/2 -left-5 flex size-[37px] -translate-y-1/2 items-center justify-center rounded-full bg-sabo-yellow"
                    >
                        <img
                            src="/images/marketing/job-chevron.svg"
                            alt=""
                            width={8}
                            height={14}
                        />
                    </span>
                    <span
                        aria-hidden
                        className="absolute top-1/2 -right-2 flex size-[37px] -translate-y-1/2 items-center justify-center rounded-full bg-sabo-yellow"
                    >
                        <img
                            src="/images/marketing/job-chevron.svg"
                            alt=""
                            width={8}
                            height={14}
                            className="rotate-180"
                        />
                    </span>

                    <p className="text-[13px] text-sabo-gray">{job.id}</p>
                    <p
                        dir="ltr"
                        className="mt-1 flex items-center justify-end gap-3 text-xl font-bold"
                    >
                        <span>{job.to}</span>
                        <img
                            src="/images/marketing/ad-route.svg"
                            alt=""
                            className="h-2 w-20"
                        />
                        <span>{job.from}</span>
                    </p>
                    <div className="mt-[11px] flex flex-wrap items-center justify-start gap-x-6 gap-y-1 text-lg font-light text-sabo-gray">
                        <span className="flex items-center gap-2.5">
                            <img
                                src="/images/marketing/ad-icon-time.svg"
                                alt=""
                                className="size-4"
                            />
                            {job.deadline}
                        </span>
                        <span className="flex items-center gap-1.5">
                            <img
                                src="/images/marketing/ad-icon-weight.svg"
                                alt=""
                                className="size-6"
                            />
                            {job.weight}
                        </span>
                    </div>
                    <p
                        dir="ltr"
                        className="mt-2 flex items-end justify-end gap-1 leading-none font-bold"
                    >
                        <span className="text-[22px]">₪</span>
                        <span className="text-[31.73px]">{job.amount}</span>
                    </p>

                    <span
                        aria-hidden
                        dir="ltr"
                        className="absolute -bottom-2 left-1/2 flex h-[17px] w-[178px] -translate-x-1/2 items-center justify-center gap-[17px] rounded-full bg-white"
                    >
                        {[0, 1, 2, 3, 4].map((dot) => (
                            <span
                                key={dot}
                                className={cn(
                                    'size-2 rounded-full',
                                    dot === 3
                                        ? 'bg-sabo-yellow'
                                        : 'bg-[#d9d9d9]',
                                )}
                            />
                        ))}
                    </span>
                </div>
            ) : null}

            <p className="mt-8 text-center text-[17px] font-bold">
                {t('marketing.work.courierJobs.upcomingTitle')}
            </p>
            <ul className="mt-4 space-y-[11px]">
                {upcoming.map((row) => (
                    <li
                        key={`${row.day}-${row.time}-${row.from}`}
                        dir="ltr"
                        className="relative h-[51px]"
                    >
                        <span className="absolute inset-y-0 left-0 w-[88.8%] rounded-full bg-sabo-surface-muted" />
                        <span
                            className={cn(
                                'absolute inset-y-0 right-0 flex w-[131px] flex-col items-center justify-center rounded-full leading-none text-white',
                                BADGE_CLASS[row.badge] ?? 'bg-sabo-gray',
                            )}
                        >
                            <span className="text-[11px]">{row.day}</span>
                            <span className="mt-0.5 text-[19px] font-bold">
                                {row.time}
                            </span>
                        </span>
                        <span className="absolute inset-y-0 right-[131px] left-3 flex items-center justify-between pe-3 text-[11px] whitespace-nowrap">
                            <img
                                src="/images/marketing/job-row-icon.svg"
                                alt=""
                                width={27}
                                height={27}
                                className="shrink-0"
                            />
                            <span className="font-bold">{row.price}</span>
                            <span>{row.weight}</span>
                            <span>{row.deadline}</span>
                            <span className="flex items-center gap-2">
                                <span>{row.to}</span>
                                <img
                                    src="/images/marketing/job-row-arrow.svg"
                                    alt=""
                                    width={31}
                                    height={7}
                                />
                                <span>{row.from}</span>
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
        </article>
    );
}

function Stat({
    label,
    value,
    note,
    noteClassName,
    shekel = false,
    icon,
}: {
    label: string;
    value: string;
    note: string;
    noteClassName: string;
    shekel?: boolean;
    icon: StatIconName;
}) {
    return (
        <div className="flex min-h-[109px] items-center justify-between gap-3 rounded-[15px] bg-white px-3 py-2 shadow-[0_0_4px_rgba(92,123,185,0.25)]">
            <div className="min-w-0 text-end">
                <p className="text-[13px] leading-tight font-bold sm:text-[17px]">
                    {label}
                </p>
                {shekel ? (
                    <p
                        className="mt-1 flex items-end justify-end gap-0.5"
                        dir="ltr"
                    >
                        <span className="pb-0.5 text-[22px] leading-none font-bold">
                            ₪
                        </span>
                        <span className="text-[28px] leading-none font-bold sm:text-[36px]">
                            {value}
                        </span>
                    </p>
                ) : (
                    <p className="mt-1 text-[28px] leading-none font-bold sm:text-[36px]">
                        {value}
                    </p>
                )}
                <p className={`text-[13px] sm:text-[17px] ${noteClassName}`}>
                    {note}
                </p>
            </div>
            <StatGlyph name={icon} />
        </div>
    );
}

function StatGlyph({ name }: { name: StatIconName }) {
    if (name === 'rating') {
        return (
            <img
                src="/images/marketing/stat-icon-rating.svg"
                alt=""
                width={73}
                height={73}
                className="shrink-0"
            />
        );
    }

    const glyph = {
        published: {
            src: '/images/marketing/stat-icon-published.svg',
            width: 31,
            height: 31,
            className: 'absolute left-[19px] top-[24px]',
        },
        active: {
            src: '/images/marketing/stat-icon-active.svg',
            width: 30,
            height: 30,
            className: 'absolute left-[22px] top-[23px]',
        },
        price: {
            src: '/images/marketing/stat-icon-price.svg',
            width: 32.0019,
            height: 31.9974,
            className: 'absolute left-[22px] top-[18px]',
        },
    }[name];

    return (
        <div className="relative h-[73px] w-[73px] shrink-0">
            <img
                src="/images/marketing/stat-icon-circle.svg"
                alt=""
                width={73}
                height={73}
            />
            <img
                src={glyph.src}
                alt=""
                width={glyph.width}
                height={glyph.height}
                className={glyph.className}
            />
        </div>
    );
}

function MonthlyShipmentsChart({
    title,
    points,
}: {
    title: string;
    points: Array<{ monthKey: string; value: number }>;
}) {
    const plotWidth =
        points.length * BAR_WIDTH + (points.length - 1) * BAR_GAP;
    const width = PLOT_X + plotWidth;
    const height = PLOT_TOP + PLOT_HEIGHT + 22;

    return (
        <svg
            role="img"
            aria-label={title}
            viewBox={`0 0 ${width} ${height}`}
            className="mt-2 h-auto w-full"
            style={{ direction: 'ltr' }}
        >
            <title>{title}</title>
            {AXIS_TICKS.map((tick) => (
                <text
                    key={tick}
                    x={PLOT_X - 8}
                    y={axisY(tick)}
                    textAnchor="end"
                    dominantBaseline="middle"
                    fill="#152217"
                    fontSize="11"
                    fontWeight="700"
                >
                    {tick}
                </text>
            ))}
            <line
                x1={PLOT_X}
                x2={PLOT_X + plotWidth}
                y1={PLOT_TOP + PLOT_HEIGHT}
                y2={PLOT_TOP + PLOT_HEIGHT}
                stroke="#e6e1d6"
                strokeWidth="1"
            />
            {points.map((point, index) => {
                const x = PLOT_X + index * (BAR_WIDTH + BAR_GAP);
                const barHeight = (point.value / DESIGN_MAX) * PLOT_HEIGHT;
                const y = PLOT_TOP + PLOT_HEIGHT - barHeight;

                return (
                    <g key={point.monthKey}>
                        <path
                            d={topRoundedBar(
                                x,
                                PLOT_TOP,
                                BAR_WIDTH,
                                PLOT_HEIGHT,
                            )}
                            fill="#f6f3ea"
                        />
                        <path
                            d={topRoundedBar(x, y, BAR_WIDTH, barHeight)}
                            fill="#ffc800"
                        />
                        <text
                            x={x + BAR_WIDTH / 2}
                            y={PLOT_TOP + PLOT_HEIGHT + 16}
                            textAnchor="middle"
                            fill="#152217"
                            fontSize="11"
                            fontWeight="700"
                        >
                            {t(`marketing.work.chartMonths.${point.monthKey}`)}
                        </text>
                    </g>
                );
            })}
        </svg>
    );
}

function axisY(tick: number): number {
    return PLOT_TOP + PLOT_HEIGHT - (tick / AXIS_MAX) * PLOT_HEIGHT;
}

function topRoundedBar(
    x: number,
    y: number,
    width: number,
    height: number,
): string {
    const radius = Math.min(width / 2, height);

    if (height <= 0) {
        return '';
    }

    return [
        `M ${x} ${y + height}`,
        `L ${x} ${y + radius}`,
        `A ${radius} ${radius} 0 0 1 ${x + radius} ${y}`,
        `L ${x + width - radius} ${y}`,
        `A ${radius} ${radius} 0 0 1 ${x + width} ${y + radius}`,
        `L ${x + width} ${y + height}`,
        'Z',
    ].join(' ');
}
