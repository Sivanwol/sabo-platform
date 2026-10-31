"use client";

import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { useState, type ReactNode } from "react";
import { HiOutlineCalendarDays, HiOutlineChevronDown } from "react-icons/hi2";
import { HiChevronLeft, HiChevronRight } from "react-icons/hi2";
import {
    MONTHLY,
    type DonutSlice,
    type InfoCell,
    type Slide,
} from "@/components/dashboard/dashboard-mocks";
import { t } from "@/lib/i18n/he";
import { cn } from "@/lib/utils";

export const CARD =
    "rounded-[25px] bg-white shadow-[0_0_4.5px_rgba(92,123,185,0.25)]";

/** Inert control for screens that don't exist yet: focusable, announced as disabled, "בקרוב" on hover/focus. */
export function Soon({
    children,
    className,
    label,
}: {
    children: ReactNode;
    className?: string;
    label?: string;
}) {
    return (
        <button
            type="button"
            aria-disabled="true"
            aria-label={label}
            onClick={(event) => event.preventDefault()}
            className={cn("group relative cursor-not-allowed", className)}
        >
            {children}
            <span className="sr-only"> ({t("dashboard.soon")})</span>
            <span
                aria-hidden
                className="pointer-events-none absolute -top-7 left-1/2 z-30 -translate-x-1/2 whitespace-nowrap rounded-full bg-sabo-dark px-3 py-1 text-xs text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
            >
                {t("dashboard.soon")}
            </span>
        </button>
    );
}

export function SectionTitle({ children }: { children: ReactNode }) {
    return <h2 className="text-[25px] font-bold text-[#1e1e1e]">{children}</h2>;
}

export function DashboardSlider({ slides, cartSrc }: { slides: Slide[]; cartSrc: string }) {
    const reduce = useReducedMotion();
    const [index, setIndex] = useState(0);
    const slide = slides[index];
    const go = (next: number) => setIndex((next + slides.length) % slides.length);

    return (
        <section
            aria-roledescription="carousel"
            className="relative flex items-center justify-between gap-3 rounded-[22px] bg-sabo-yellow px-5 pb-[26px] pt-[18px]"
        >
            <button
                type="button"
                aria-label={t("dashboard.slider.next")}
                onClick={() => go(index + 1)}
                className="flex size-10 shrink-0 items-center justify-center rounded-full bg-white focus-visible:outline-2 focus-visible:outline-sabo-dark"
            >
                <HiChevronRight className="size-[18px] rotate-180" aria-hidden />
            </button>

            <div className="flex min-w-0 flex-1 items-center justify-start gap-7 px-2 sm:px-6">
                <AnimatePresence mode="wait" initial={false}>
                    <motion.div
                        key={index}
                        initial={reduce ? false : { opacity: 0, y: 6 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduce ? undefined : { opacity: 0, y: -6 }}
                        transition={{ duration: reduce ? 0 : 0.18 }}
                        className="flex min-w-0 flex-1 items-center gap-7"
                        aria-live="polite"
                    >
                        <div className="hidden h-[121px] w-[158px] shrink-0 overflow-hidden sm:block">
                            <img
                                src={cartSrc}
                                alt=""
                                className="relative max-w-none"
                                style={{
                                    height: "155.56%",
                                    width: "130.23%",
                                    left: "-15.64%",
                                    top: "-27.78%",
                                }}
                            />
                        </div>
                        <div className="flex min-w-0 flex-1 flex-col items-start gap-1.5">
                            <span className="rounded-full bg-sabo-dark px-3 py-1 text-xs font-medium text-white">
                                {t("dashboard.slider.tag")}
                            </span>
                            <p className="text-lg font-medium text-sabo-dark sm:text-xl">{slide.title}</p>
                            <p className="text-[15px] font-light text-sabo-dark">{slide.body}</p>
                        </div>
                    </motion.div>
                </AnimatePresence>
            </div>

            <button
                type="button"
                aria-label={t("dashboard.slider.previous")}
                onClick={() => go(index - 1)}
                className="flex size-10 shrink-0 items-center justify-center rounded-full bg-white focus-visible:outline-2 focus-visible:outline-sabo-dark"
            >
                <HiChevronLeft className="size-[18px] rotate-180" aria-hidden />
            </button>

            <div className="absolute inset-x-0 bottom-3 flex justify-center gap-1.5">
                {slides.map((_, i) => (
                    <button
                        key={i}
                        type="button"
                        aria-label={t("dashboard.slider.goTo", { n: i + 1 })}
                        aria-current={i === index}
                        onClick={() => setIndex(i)}
                        className={cn(
                            "h-2 rounded-full transition-all",
                            i === index ? "w-[22px] bg-sabo-dark" : "w-2 bg-sabo-dark/25",
                        )}
                    />
                ))}
            </div>
        </section>
    );
}

export function InfoGrid({ cells, cols }: { cells: InfoCell[]; cols: string }) {
    return (
        <dl className={cn("grid w-full gap-3", cols)}>
            {cells.map((cell) => (
                <div key={cell.label} className="flex flex-col gap-1 rounded-[16px] bg-[#f3f4f5] px-4 py-3.5">
                    <dt className="text-[13px] text-[#7c7878]">{cell.label}</dt>
                    <dd className="text-[15px] font-medium text-sabo-dark">{cell.value}</dd>
                </div>
            ))}
        </dl>
    );
}

export function WelcomeHeader({ name }: { name: string }) {
    return (
        <>
            <h2 className="text-[25px] font-bold text-[#1e1e1e]">
                {t("dashboard.welcome.title", { name })}
            </h2>
            <p className="text-base font-light text-[#7c7878]">{t("dashboard.welcome.subtitle")}</p>
        </>
    );
}

function polar(cx: number, cy: number, r: number, angle: number) {
    return [cx + r * Math.cos(angle), cy + r * Math.sin(angle)] as const;
}

function Donut({ slices }: { slices: DonutSlice[] }) {
    const total = slices.reduce((sum, s) => sum + s.value, 0);
    const r = 56;
    const cx = 70;
    let start = -Math.PI / 2;

    return (
        <div className="relative size-[140px] shrink-0">
            <svg viewBox="0 0 140 140" className="size-full" role="img" aria-label={`${total} ${t("dashboard.stats.deliveries")}`}>
                {slices.map((s) => {
                    const sweep = (s.value / total) * Math.PI * 2;
                    const end = start + sweep;
                    const [x1, y1] = polar(cx, cx, r, start);
                    const [x2, y2] = polar(cx, cx, r, end - 0.03);
                    const large = sweep > Math.PI ? 1 : 0;
                    const d = `M ${x1} ${y1} A ${r} ${r} 0 ${large} 1 ${x2} ${y2}`;
                    start = end;
                    return (
                        <path
                            key={s.label}
                            d={d}
                            fill="none"
                            stroke={s.color}
                            strokeWidth={26}
                            strokeLinecap="butt"
                        />
                    );
                })}
            </svg>
            <div className="absolute inset-0 flex flex-col items-center justify-center">
                <span className="text-2xl font-bold text-sabo-dark">{total}</span>
                <span className="text-xs text-[#7c7878]">{t("dashboard.stats.deliveries")}</span>
            </div>
        </div>
    );
}

function DonutCard({ title, slices }: { title: string; slices: DonutSlice[] }) {
    return (
        <div className="flex min-w-0 flex-1 flex-col items-start gap-3.5 rounded-[18px] bg-[#f8f8f8] p-5">
            <h3 className="text-base font-medium text-sabo-dark">{title}</h3>
            <div className="flex w-full flex-wrap items-center gap-[18px]">
                <Donut slices={slices} />
                <ul className="flex flex-col gap-2">
                    {slices.map((s) => (
                        <li key={s.label} className="flex items-center gap-2 text-[13px]">
                            <span className="size-2.5 rounded-full" style={{ background: s.color }} aria-hidden />
                            <span className="text-[#7c7878]">{s.label}</span>
                            <span className="font-medium text-sabo-dark">{s.value}</span>
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}

function MonthlyChart() {
    const w = 860;
    const h = 150;
    const padX = 30;
    const max = 36;
    const pts = MONTHLY.map((m, i) => ({
        x: padX + (i * (w - padX * 2)) / (MONTHLY.length - 1),
        y: h - 20 - (m.value / max) * (h - 40),
        ...m,
    }));
    const line = pts.map((p, i) => `${i ? "L" : "M"} ${p.x} ${p.y}`).join(" ");
    const area = `${line} L ${pts[pts.length - 1].x} ${h} L ${pts[0].x} ${h} Z`;
    const total = MONTHLY.reduce((s, m) => s + m.value, 0);

    return (
        <div className="flex w-full flex-col gap-3 rounded-[18px] bg-[#f8f8f8] p-5">
            <div className="flex items-baseline justify-between">
                <h3 className="text-base font-medium text-sabo-dark">{t("dashboard.stats.byMonth")}</h3>
                <p className="text-sm text-[#7c7878]">
                    <span className="text-[22px] font-bold text-sabo-dark">{total}</span>{" "}
                    {t("dashboard.stats.halfYear")}
                </p>
            </div>
            <svg viewBox={`0 0 ${w} ${h + 22}`} className="w-full" style={{ direction: "ltr" }} role="img" aria-label={t("dashboard.stats.byMonth")}>
                <defs>
                    <linearGradient id="monthly-fill" x1="0" x2="0" y1="0" y2="1">
                        <stop offset="0" stopColor="#ffc800" stopOpacity="0.5" />
                        <stop offset="1" stopColor="#ffc800" stopOpacity="0" />
                    </linearGradient>
                </defs>
                <path d={area} fill="url(#monthly-fill)" />
                <path d={line} fill="none" stroke="#152217" strokeWidth={1.5} />
                {pts.map((p) => (
                    <g key={p.month}>
                        <circle cx={p.x} cy={p.y} r={4} fill="#ffc800" stroke="#152217" strokeWidth={1.5} />
                        <text x={p.x} y={p.y - 10} textAnchor="middle" fontSize={12} fontWeight={500} fill="#152217">
                            {p.value}
                        </text>
                        <text x={p.x} y={h + 14} textAnchor="middle" fontSize={11} fill="#7c7878">
                            {p.month}
                        </text>
                    </g>
                ))}
            </svg>
        </div>
    );
}

function FilterPill({ children, calendar }: { children: ReactNode; calendar?: boolean }) {
    return (
        <Soon className="flex items-center gap-2 rounded-full border border-[#ededed] bg-white px-4 py-2.5 text-sm text-sabo-dark">
            {calendar ? (
                <HiOutlineCalendarDays className="size-3.5" aria-hidden />
            ) : (
                <HiOutlineChevronDown className="size-3.5" aria-hidden />
            )}
            {children}
        </Soon>
    );
}

export function StatsCard({
    primary,
    secondary,
    filterLabel,
}: {
    primary: { title: string; slices: DonutSlice[] };
    secondary: { title: string; slices: DonutSlice[] };
    filterLabel: string;
}) {
    return (
        <section className={cn(CARD, "flex flex-col gap-[22px] px-[30px] py-7")}>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <SectionTitle>{t("dashboard.stats.title")}</SectionTitle>
                <div className="flex flex-wrap gap-2.5">
                    <FilterPill calendar>{t("dashboard.stats.dateRange")}</FilterPill>
                    <FilterPill>{filterLabel}</FilterPill>
                    <FilterPill>{t("dashboard.stats.filterTypes")}</FilterPill>
                </div>
            </div>
            <div className="flex flex-col gap-5 md:flex-row">
                <DonutCard title={primary.title} slices={primary.slices} />
                <DonutCard title={secondary.title} slices={secondary.slices} />
            </div>
            <MonthlyChart />
        </section>
    );
}

export function BottomBar({
    label,
    count,
    children,
}: {
    label: string;
    count: number;
    children: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-[22px] bg-sabo-dark px-6 py-3.5 text-white">
            <p className="flex items-center gap-3 text-lg font-medium">
                <span className="text-[25px] font-bold text-sabo-yellow">{count}</span>
                {label}
            </p>
            <div className="flex flex-wrap gap-2.5">{children}</div>
        </div>
    );
}

export const BTN_PRIMARY = "rounded-full bg-sabo-yellow px-5 py-2.5 text-sm font-medium text-sabo-dark";
export const BTN_OUTLINE = "rounded-full border border-current px-5 py-2.5 text-sm font-medium";
