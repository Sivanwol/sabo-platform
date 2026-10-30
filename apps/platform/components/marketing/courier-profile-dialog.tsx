"use client";

import Link from "next/link";
import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { useState } from "react";
import { t } from "@/lib/i18n/he";

import { useModalA11y } from "@/components/marketing/use-modal-a11y";
import { scheduleLayout } from "@/lib/advertiser-courier-search";
import type { MarketingAdvertiserCourier } from "@/lib/load-marketing";
import { marketingPortraitFallback } from "@/lib/marketing-portrait";

const VISIBLE_SLOTS = 3;

const REVIEWER_FACES = [
    "/images/marketing/how/face-reviewer-1.png",
    "/images/marketing/how/face-reviewer-2.png",
    "/images/marketing/how/face-reviewer-3.png",
] as const;

const STAT_ICONS = [
    "/images/marketing/figma/icons/stat-map.png",
    "/images/marketing/figma/icons/stat-boxes.png",
    "/images/marketing/figma/icons/stat-kettlebell.png",
] as const;

const HOUR_ICONS: Record<string, string> = {
    morning: "/images/marketing/figma/icons/time-morning.png",
    noon: "/images/marketing/figma/icons/time-noon.png",
    evening: "/images/marketing/figma/icons/time-evening.png",
    same_day: "/images/marketing/figma/icons/time-noon.png",
    next_day: "/images/marketing/figma/icons/time-evening.png",
};

type CourierProfileProps = {
    courier: MarketingAdvertiserCourier;
    registerHref: string;
    onClose?: () => void;
};

/** Figma 463:1730 (working hours) and 462:1233 (delivery times): same card, different schedule block. */
export function CourierProfileCard({
    courier,
    registerHref,
    onClose,
}: CourierProfileProps) {
    const [expanded, setExpanded] = useState(false);
    const layout = scheduleLayout(courier);
    const slots = layout === "hours" ? courier.hours : courier.delivery_times;
    const visibleSlots = expanded ? slots : slots.slice(0, VISIBLE_SLOTS);
    const faces =
        courier.face_urls.length > 0 ? courier.face_urls : [...REVIEWER_FACES];
    const stats = [
        {
            value: courier.work_area,
            label: t("marketing.advertiserCourierProfile.workArea"),
            icon: STAT_ICONS[0],
        },
        {
            value: String(courier.trips_count),
            label: t("marketing.advertiserCourierProfile.deliveries"),
            icon: STAT_ICONS[1],
        },
        {
            value: courier.load_capacity,
            label: t("marketing.advertiserCourierProfile.loadCapacity"),
            icon: STAT_ICONS[2],
        },
    ];

    return (
        <article
            dir="rtl"
            className="relative grid gap-5 p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_minmax(0,325px)]"
        >
            <img
                src="/images/marketing/work-motion-bars.svg"
                alt=""
                aria-hidden
                className="pointer-events-none absolute end-0 bottom-0 w-[107px] opacity-90"
            />

            {onClose ? (
                <button
                    type="button"
                    onClick={onClose}
                    aria-label={t("marketing.courierShipTypes.close")}
                    className="absolute start-5 top-5 z-10 flex size-9 items-center justify-center rounded-full hover:bg-sabo-surface-muted focus-visible:outline-2 focus-visible:outline-sabo-dark"
                >
                    <img
                        src="/images/marketing/how/close.svg"
                        alt=""
                        width={25}
                        height={25}
                        className="size-5"
                    />
                </button>
            ) : null}

            <div className="relative z-10 min-w-0 md:order-1">
                <h2 className="pe-2 ps-10 font-marketing text-[clamp(2rem,4vw,3.125rem)] leading-[1.5] font-extrabold tracking-tight text-sabo-dark">
                    {courier.name}
                </h2>
                <p className="mt-3 max-w-[34rem] text-[18px] leading-snug font-light text-sabo-dark">
                    {courier.bio}
                </p>

                <ul className="mt-5 grid grid-cols-3 gap-2 sm:gap-3">
                    {stats.map((stat) => (
                        <li
                            key={stat.label}
                            className="flex flex-col items-center justify-center rounded-[15px] bg-white px-2 py-4 text-center shadow-[0_0_4.5px_rgba(92,123,185,0.25)]"
                        >
                            <img
                                src={stat.icon}
                                alt=""
                                className="mb-1 h-[72px] w-auto max-w-[118px] object-contain"
                            />
                            <span className="text-[25px] leading-tight font-bold text-sabo-dark/80">
                                {stat.value}
                            </span>
                            <span className="mt-0.5 text-[18px] font-light text-sabo-dark/80">
                                {stat.label}
                            </span>
                        </li>
                    ))}
                </ul>

                <div className="my-5 h-px bg-black/10" />

                {slots.length > 0 ? (
                    <section>
                        <div className="flex items-center justify-between gap-3">
                            <h3 className="font-marketing text-[25px] font-bold text-sabo-dark">
                                {layout === "hours"
                                    ? t("marketing.advertiserCourierProfile.workHours")
                                    : t("marketing.advertiserCourierProfile.deliveryTimes")}
                            </h3>
                            {!expanded && slots.length > VISIBLE_SLOTS ? (
                                <button
                                    type="button"
                                    onClick={() => setExpanded(true)}
                                    className="inline-flex items-center gap-2 rounded-full bg-[#f3f4f5] px-4 py-2 text-base text-sabo-dark focus-visible:outline-2 focus-visible:outline-sabo-dark"
                                >
                                    {t("marketing.advertiserCourierProfile.showMore")}
                                    <img
                                        src="/images/marketing/figma/icons/view-more.svg"
                                        alt=""
                                        className="size-4"
                                        onError={(event) => {
                                            event.currentTarget.style.display = "none";
                                        }}
                                    />
                                </button>
                            ) : null}
                        </div>
                        <ul className="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                            {visibleSlots.map((slot) => (
                                <li
                                    key={slot.key}
                                    className="flex items-center justify-end gap-3 rounded-[13px] bg-white px-2 py-1.5 shadow-[0_0_4px_rgba(92,123,185,0.25)]"
                                >
                                    <div className="min-w-0 text-end">
                                        <p className="text-[16px] font-light text-sabo-dark/80">
                                            {slot.label}
                                        </p>
                                        <p
                                            dir="ltr"
                                            className="text-end text-[12.5px] font-light text-sabo-dark/80"
                                        >
                                            {slot.range}
                                        </p>
                                    </div>
                                    <img
                                        src={
                                            HOUR_ICONS[slot.key] ??
                                            "/images/marketing/figma/icons/time-noon.png"
                                        }
                                        alt=""
                                        className="h-[46px] w-[55px] shrink-0 object-contain"
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}

                <section className="mt-5">
                    <h3 className="font-marketing text-[25px] font-bold text-sabo-dark">
                        {t("marketing.advertiserCourierProfile.shipmentTypes")}
                    </h3>
                    <ul className="mt-3 flex flex-wrap gap-2">
                        {courier.shipment_types.map((label) => (
                            <li
                                key={label}
                                className="inline-flex min-h-[42px] items-center rounded-full bg-[#fff7eb] px-3 text-[12.24px] font-light text-sabo-dark/80"
                            >
                                {label}
                            </li>
                        ))}
                    </ul>
                </section>
            </div>

            <aside className="relative z-10 order-first flex min-w-0 flex-col gap-3 md:order-2">
                <div className="relative overflow-hidden rounded-[24px] bg-sabo-surface-muted">
                    <img
                        src={courier.profile_image_url || courier.photo_url}
                        alt=""
                        onError={marketingPortraitFallback}
                        className="aspect-[325/405] max-h-[405px] w-full object-cover"
                    />
                    <div className="absolute inset-x-2 bottom-2 flex flex-col gap-1.5 text-xs font-medium sm:text-sm">
                        <span className="flex min-h-[71px] items-center justify-between gap-3 rounded-e-full bg-sabo-red pe-3 ps-4 text-[20px] leading-tight text-white">
                            <span className="text-end whitespace-pre-line">
                                {courier.vehicle_label.replace(" עד ", "\nעד ")}
                            </span>
                            <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#f3f4f5]">
                                <img
                                    src="/images/marketing/bus-mini.svg"
                                    alt=""
                                    className="size-[35px]"
                                />
                            </span>
                        </span>
                        <span className="flex min-h-[71px] items-center justify-between gap-3 rounded-e-full bg-[#f3f4f5] pe-3 ps-4 text-sabo-dark">
                            <span className="text-end">
                                <span className="block text-[20px] leading-none font-medium">
                                    {courier.joined_label}
                                </span>
                                <span className="mt-1 block text-[12px] font-light">
                                    {courier.joined_date}
                                </span>
                            </span>
                            <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-white">
                                <img
                                    src="/images/marketing/seniority-bars.svg"
                                    alt=""
                                    className="h-6 w-[23px]"
                                />
                            </span>
                        </span>
                    </div>
                </div>

                <div className="flex items-center justify-between gap-3 rounded-[15px] bg-[#fff7eb] px-3 py-3">
                    <div className="flex -space-x-2 space-x-reverse">
                        {faces.slice(0, 3).map((url) => (
                            <img
                                key={url}
                                src={url}
                                alt=""
                                onError={marketingPortraitFallback}
                                className="size-[45px] rounded-full object-cover ring-2 ring-white"
                            />
                        ))}
                        <span className="flex size-[45px] items-center justify-center rounded-full bg-sabo-yellow text-[18px] font-bold text-sabo-dark ring-2 ring-white">
                            +{courier.extra_faces}
                        </span>
                    </div>
                    <div className="text-end">
                        <p className="inline-flex items-center gap-1 text-[40px] leading-none font-bold text-sabo-dark">
                            {courier.rating}
                            <img
                                src="/images/marketing/offer-star.svg"
                                alt=""
                                className="size-[26px]"
                            />
                        </p>
                        <p className="mt-1 text-[18px] font-light text-sabo-dark">
                            {courier.rating_count} {t("marketing.couriers.ratings")}
                        </p>
                    </div>
                </div>

                {/* ponytail: contact details unlock after sign-up, so both actions go to registration. */}
                <Link
                    href={registerHref}
                    className="flex h-[62px] items-center justify-center rounded-full bg-sabo-dark text-[20px] font-medium text-white hover:bg-sabo-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow"
                >
                    {t("marketing.advertiserCourierProfile.contact")}
                </Link>
                <Link
                    href={registerHref}
                    className="flex h-[62px] items-center justify-center rounded-full bg-sabo-yellow text-[20px] font-medium text-sabo-dark hover:bg-sabo-black hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark"
                >
                    {t("marketing.advertiserCourierProfile.invite")}
                </Link>
            </aside>
        </article>
    );
}

type CourierProfileDialogProps = {
    courier: MarketingAdvertiserCourier | null;
    registerHref: string;
    onClose: () => void;
};

/** Profile popup driven by a couriers_pool entry. Stacks above the how-it-works dialog (z-60 vs z-50). */
export function CourierProfileDialog({
    courier,
    registerHref,
    onClose,
}: CourierProfileDialogProps) {
    const reduceMotion = useReducedMotion();
    const dialogRef = useModalA11y<HTMLDivElement>(courier !== null, onClose);

    return (
        <AnimatePresence>
            {courier ? (
                <motion.div
                    key="courier-profile"
                    className="fixed inset-0 z-[60] flex items-center justify-center bg-black/45 p-4"
                    role="presentation"
                    initial={reduceMotion ? false : { opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={reduceMotion ? undefined : { opacity: 0 }}
                    transition={{ duration: 0.18 }}
                    onClick={onClose}
                >
                    <motion.div
                        ref={dialogRef}
                        role="dialog"
                        aria-modal="true"
                        aria-label={courier.name}
                        tabIndex={-1}
                        className="relative max-h-[min(90vh,856px)] w-full max-w-[1145px] overflow-y-auto rounded-[39px] bg-white shadow-[0_0_109px_rgba(0,0,0,0.15)] outline-none"
                        initial={reduceMotion ? false : { opacity: 0, y: 16 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: 16 }}
                        transition={{ duration: 0.22 }}
                        onClick={(event) => event.stopPropagation()}
                    >
                        <CourierProfileCard
                            courier={courier}
                            registerHref={registerHref}
                            onClose={onClose}
                        />
                    </motion.div>
                </motion.div>
            ) : null}
        </AnimatePresence>
    );
}
