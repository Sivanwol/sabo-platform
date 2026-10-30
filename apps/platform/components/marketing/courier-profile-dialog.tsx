"use client";

import Link from "next/link";
import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { useState } from "react";
import { t } from "@/lib/i18n/he";

import { useModalA11y } from "@/components/marketing/use-modal-a11y";
import { scheduleLayout } from "@/lib/advertiser-courier-search";
import type { MarketingAdvertiserCourier } from "@/lib/load-marketing";

const VISIBLE_SLOTS = 3;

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
    const stats = [
        {
            value: courier.load_capacity,
            label: t("marketing.advertiserCourierProfile.loadCapacity"),
        },
        {
            value: String(courier.trips_count),
            label: t("marketing.advertiserCourierProfile.deliveries"),
        },
        {
            value: courier.work_area,
            label: t("marketing.advertiserCourierProfile.workArea"),
        },
    ];

    return (
        <article
            dir="rtl"
            className="relative grid gap-5 p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_minmax(0,280px)]"
        >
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

            <div className="min-w-0 md:order-1">
                <h2 className="pe-2 ps-10 font-marketing text-[clamp(2rem,4vw,3.5rem)] leading-none font-extrabold text-sabo-dark">
                    {courier.name}
                </h2>
                <p className="mt-3 max-w-[34rem] text-sm leading-snug font-light text-sabo-dark sm:text-base">
                    {courier.bio}
                </p>

                <ul className="mt-5 grid grid-cols-3 gap-2 sm:gap-3">
                    {stats.map((stat) => (
                        <li
                            key={stat.label}
                            className="flex flex-col items-center justify-center rounded-2xl border border-black/5 bg-white px-2 py-4 text-center shadow-sabo-card"
                        >
                            <span className="text-lg leading-tight font-bold text-sabo-dark sm:text-2xl">
                                {stat.value}
                            </span>
                            <span className="mt-1 text-xs font-light text-sabo-dark/70 sm:text-sm">
                                {stat.label}
                            </span>
                        </li>
                    ))}
                </ul>

                <div className="my-5 h-px bg-black/10" />

                {slots.length > 0 ? (
                    <section>
                        <div className="flex items-center justify-between gap-3">
                            <h3 className="font-marketing text-xl font-extrabold text-sabo-dark sm:text-2xl">
                                {layout === "hours"
                                    ? t("marketing.advertiserCourierProfile.workHours")
                                    : t("marketing.advertiserCourierProfile.deliveryTimes")}
                            </h3>
                            {!expanded && slots.length > VISIBLE_SLOTS ? (
                                <button
                                    type="button"
                                    onClick={() => setExpanded(true)}
                                    className="rounded-full bg-sabo-surface-muted px-3 py-1 text-xs text-sabo-dark focus-visible:outline-2 focus-visible:outline-sabo-dark"
                                >
                                    {t("marketing.advertiserCourierProfile.showMore")}
                                </button>
                            ) : null}
                        </div>
                        <ul className="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                            {visibleSlots.map((slot) => (
                                <li
                                    key={slot.key}
                                    className="rounded-2xl border border-black/5 bg-white px-4 py-2 text-start shadow-sabo-card"
                                >
                                    <p className="text-sm font-medium text-sabo-dark">
                                        {slot.label}
                                    </p>
                                    <p
                                        dir="ltr"
                                        className="text-start text-xs font-light text-sabo-dark/70"
                                    >
                                        {slot.range}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}

                <section className="mt-5">
                    <h3 className="font-marketing text-xl font-extrabold text-sabo-dark sm:text-2xl">
                        {t("marketing.advertiserCourierProfile.shipmentTypes")}
                    </h3>
                    <ul className="mt-3 flex flex-wrap gap-2">
                        {courier.shipment_types.map((label) => (
                            <li
                                key={label}
                                className="inline-flex min-h-[33px] items-center rounded-full bg-[#fdf5e0] px-4 text-xs font-light text-sabo-dark sm:text-sm"
                            >
                                {label}
                            </li>
                        ))}
                    </ul>
                </section>
            </div>

            <aside className="order-first flex min-w-0 flex-col gap-3 md:order-2">
                <div className="relative overflow-hidden rounded-[24px] bg-sabo-surface-muted">
                    <img
                        src={courier.profile_image_url || courier.photo_url}
                        alt=""
                        className="aspect-[4/5] max-h-[360px] w-full object-cover"
                    />
                    <div className="absolute inset-x-2 bottom-2 flex flex-col gap-1.5 text-xs font-bold sm:text-sm">
                        <span className="rounded-full bg-sabo-red px-4 py-2 text-white">
                            {courier.vehicle_label}
                        </span>
                        <span className="rounded-full bg-white/95 px-4 py-2 text-sabo-dark">
                            {courier.joined_label}
                            <span className="block text-[11px] font-light">
                                {courier.joined_date}
                            </span>
                        </span>
                    </div>
                </div>

                <div className="flex items-center justify-between gap-3 rounded-2xl bg-sabo-cream px-3 py-3">
                    <div className="flex -space-x-2 space-x-reverse">
                        {courier.face_urls.slice(0, 3).map((url) => (
                            <img
                                key={url}
                                src={url}
                                alt=""
                                className="size-9 rounded-full object-cover ring-2 ring-white"
                            />
                        ))}
                        <span className="flex size-9 items-center justify-center rounded-full bg-sabo-yellow text-xs font-bold text-sabo-dark ring-2 ring-white">
                            +{courier.extra_faces}
                        </span>
                    </div>
                    <div className="text-end">
                        <p className="text-2xl leading-none font-extrabold text-sabo-dark">
                            {courier.rating}
                        </p>
                        <p className="mt-1 text-xs text-sabo-dark/70">
                            {courier.rating_count} {t("marketing.couriers.ratings")}
                        </p>
                    </div>
                </div>

                {/* ponytail: contact details unlock after sign-up, so both actions go to registration. */}
                <Link
                    href={registerHref}
                    className="flex h-[52px] items-center justify-center rounded-full bg-sabo-dark text-base font-medium text-white hover:bg-sabo-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow"
                >
                    {t("marketing.advertiserCourierProfile.contact")}
                </Link>
                <Link
                    href={registerHref}
                    className="flex h-[52px] items-center justify-center rounded-full bg-sabo-yellow text-base font-medium text-sabo-dark hover:bg-sabo-black hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark"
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
                        className="relative max-h-[min(90vh,856px)] w-full max-w-[1010px] overflow-y-auto rounded-[39px] bg-white shadow-[0_0_109px_rgba(0,0,0,0.15)] outline-none"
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
