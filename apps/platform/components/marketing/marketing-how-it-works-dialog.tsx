"use client";

import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import {
    useCallback,
    useEffect,
    useRef,
    useState,
    type MutableRefObject,
} from "react";
import { t } from "@/lib/i18n/he";

import { CourierProfileCard } from "@/components/marketing/courier-profile-dialog";
import { MarketingPillLink } from "@/components/marketing/marketing-header";
import {
    MarketingOfferCard,
    type MarketingOfferCardLabels,
} from "@/components/marketing/marketing-offer-card";
import { useModalA11y } from "@/components/marketing/use-modal-a11y";
import type { MarketingAdvertiserCourier } from "@/lib/load-marketing";
import {
    clearOfferIdleTimer,
    restartOfferIdleTimer,
} from "@/lib/offer-idle";
import type {
    MarketingHowItWorksAd,
    MarketingHowItWorksStep,
    MarketingHomeRoutes,
} from "@/types/marketing";

/** Advertiser steps read couriers_pool ids; the offers step opens a profile on top of this dialog. */
export type AdvertiserHowItWorks = {
    couriers: MarketingAdvertiserCourier[];
    onOpenCourier: (courierId: string) => void;
};

type MarketingHowItWorksDialogProps = {
    step: MarketingHowItWorksStep | null;
    routes: MarketingHomeRoutes;
    advertiser?: AdvertiserHowItWorks;
    onClose: () => void;
};

export function MarketingHowItWorksDialog({
    step,
    routes,
    advertiser,
    onClose,
}: MarketingHowItWorksDialogProps) {
    const reduceMotion = useReducedMotion();
    const resetOfferingRef = useRef<() => boolean>(() => false);
    const registerHref = advertiser
        ? routes.registerBusiness
        : routes.registerCourier;

    const handleEscapeOrBackdrop = useCallback(() => {
        if (resetOfferingRef.current()) {
            return;
        }

        onClose();
    }, [onClose]);

    const dialogRef = useModalA11y<HTMLDivElement>(
        step !== null,
        handleEscapeOrBackdrop,
    );
    const chosenCourier = advertiser?.couriers.find(
        (courier) => courier.id === step?.chosen_courier_id,
    );

    return (
        <AnimatePresence>
            {step ? (
                <motion.div
                    key={step.key}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
                    role="presentation"
                    initial={reduceMotion ? false : { opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={reduceMotion ? undefined : { opacity: 0 }}
                    transition={{ duration: 0.18 }}
                    onClick={handleEscapeOrBackdrop}
                >
                    <motion.div
                        ref={dialogRef}
                        role="dialog"
                        aria-modal="true"
                        aria-label={step.title}
                        tabIndex={-1}
                        dir="rtl"
                        className="relative max-h-[min(90vh,856px)] w-full max-w-[798px] overflow-y-auto rounded-[39px] bg-white px-5 pt-8 pb-12 shadow-[0_0_109px_rgba(0,0,0,0.15)] outline-none sm:px-14 sm:pt-10 sm:pb-14"
                        initial={reduceMotion ? false : { opacity: 0, y: 16 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: 16 }}
                        transition={{ duration: 0.22 }}
                        onClick={(event) => {
                            event.stopPropagation();
                            resetOfferingRef.current();
                        }}
                    >
                        <button
                            type="button"
                            onClick={onClose}
                            aria-label={t("marketing.courierShipTypes.close")}
                            className="absolute start-5 top-5 flex size-9 items-center justify-center rounded-full hover:bg-sabo-surface-muted focus-visible:outline-2 focus-visible:outline-sabo-dark"
                        >
                            <img
                                src="/images/marketing/how/close.svg"
                                alt=""
                                width={25}
                                height={25}
                                className="size-5"
                            />
                        </button>

                        <h2
                            className={`text-center font-marketing leading-none font-extrabold ${
                                step.key === "offers"
                                    ? "text-[clamp(1.75rem,4vw,3.125rem)] text-[#1e1e1e]"
                                    : "text-[clamp(1.75rem,4vw,3.125rem)] text-sabo-dark"
                            }`}
                        >
                            {(advertiser && step.dialog_title) || step.title}
                        </h2>
                        <p
                            className={`mx-auto mt-3 max-w-[36rem] text-center leading-snug ${
                                step.key === "offers"
                                    ? "text-[clamp(1.25rem,2.8vw,2.5rem)] font-normal text-[#152217]"
                                    : "text-[clamp(1.125rem,2.4vw,2.5rem)] font-light text-sabo-dark"
                            }`}
                        >
                            {(advertiser && step.dialog_subtitle) || step.body}
                        </p>

                        <div className="mt-8">
                            {step.key === "register" ? (
                                <RegisterOptions options={step.options ?? []} />
                            ) : null}
                            {step.key === "offers" && advertiser ? (
                                <AdvertiserOffers
                                    couriers={advertiser.couriers}
                                    ids={step.offer_courier_ids ?? []}
                                    onOpen={advertiser.onOpenCourier}
                                />
                            ) : null}
                            {step.key === "offers" && !advertiser ? (
                                <OffersGrid
                                    ads={step.ads ?? []}
                                    labels={{
                                        offerLabel:
                                            step.offer_label ?? "הצעה שלי",
                                        takeLabel:
                                            step.take_label ?? "לקיחת פרסום",
                                        sendOfferLabel:
                                            step.send_offer_label ??
                                            "שליחת ההצעה שלי",
                                    }}
                                    registerHref={routes.registerCourier}
                                    resetOfferingRef={resetOfferingRef}
                                />
                            ) : null}
                            {step.key === "earn" && chosenCourier ? (
                                <div className="overflow-hidden rounded-[24px] shadow-sabo-card">
                                    <CourierProfileCard
                                        courier={chosenCourier}
                                        registerHref={registerHref}
                                    />
                                </div>
                            ) : null}
                            {step.key === "earn" && !chosenCourier && step.profile ? (
                                <EarnProfile profile={step.profile} />
                            ) : null}
                        </div>

                        <div className="mt-6 flex translate-y-4 justify-center sm:translate-y-6">
                            <MarketingPillLink
                                href={registerHref}
                                className="min-w-[270px] px-10 py-3.5 text-xl sm:min-w-[325px]"
                            >
                                {step.cta_label}
                            </MarketingPillLink>
                        </div>
                    </motion.div>
                </motion.div>
            ) : null}
        </AnimatePresence>
    );
}

function RegisterOptions({
    options,
}: {
    options: Array<{
        label: string;
        image_url?: string;
        description?: string;
    }>;
}) {
    const textOnly = options.every((option) => !option.image_url);

    return (
        <ul className="mx-auto flex max-w-[554px] flex-col gap-5">
            {options.map((option) => (
                <li
                    key={option.label}
                    className={
                        textOnly
                            ? "flex min-h-[120px] flex-col justify-center gap-2 rounded-[23px] bg-white px-6 py-5 text-end shadow-sabo-card sm:min-h-[140px]"
                            : "flex min-h-[120px] items-center justify-between gap-4 rounded-[23px] bg-white px-5 py-4 shadow-sabo-card sm:min-h-[173px]"
                    }
                >
                    <span className="min-w-0">
                        <span
                            className={
                                textOnly
                                    ? "block text-[clamp(1.5rem,2.5vw,2rem)] font-bold text-sabo-dark"
                                    : "block text-[clamp(1.125rem,2vw,1.9rem)] font-medium text-sabo-dark/80"
                            }
                        >
                            {option.label}
                        </span>
                        {option.description ? (
                            <span className="mt-1 block text-sm leading-snug font-light text-sabo-dark/70 sm:text-base">
                                {option.description}
                            </span>
                        ) : null}
                    </span>
                    {option.image_url ? (
                        <img
                            src={option.image_url}
                            alt=""
                            className="h-[min(128px,28vw)] w-auto max-w-[38%] object-contain"
                        />
                    ) : null}
                </li>
            ))}
        </ul>
    );
}

function OffersGrid({
    ads,
    labels,
    registerHref,
    resetOfferingRef,
}: {
    ads: MarketingHowItWorksAd[];
    labels: MarketingOfferCardLabels;
    registerHref: string;
    resetOfferingRef: MutableRefObject<() => boolean>;
}) {
    const [offeringIndex, setOfferingIndex] = useState<number | null>(null);
    const idleTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    const bumpIdle = useCallback(() => {
        if (offeringIndex === null) {
            return;
        }

        idleTimerRef.current = restartOfferIdleTimer(idleTimerRef.current, () =>
            setOfferingIndex(null),
        );
    }, [offeringIndex]);

    useEffect(() => {
        resetOfferingRef.current = () => {
            if (offeringIndex === null) {
                return false;
            }

            setOfferingIndex(null);

            return true;
        };

        return () => {
            resetOfferingRef.current = () => false;
        };
    }, [offeringIndex, resetOfferingRef]);

    useEffect(() => {
        if (offeringIndex === null) {
            idleTimerRef.current = clearOfferIdleTimer(idleTimerRef.current);

            return;
        }

        idleTimerRef.current = restartOfferIdleTimer(idleTimerRef.current, () =>
            setOfferingIndex(null),
        );

        return () => {
            idleTimerRef.current = clearOfferIdleTimer(idleTimerRef.current);
        };
    }, [offeringIndex]);

    return (
        <ul className="mx-auto grid max-w-[686px] grid-cols-1 justify-items-center gap-x-[26px] gap-y-[14px] sm:grid-cols-2">
            {ads.map((ad, index) => (
                <li
                    key={`${ad.title}-${ad.when_date}-${ad.when_time}-${ad.price_ils}-${index}`}
                    className="w-full max-w-[330px]"
                >
                    <MarketingOfferCard
                        ad={ad}
                        labels={labels}
                        registerHref={registerHref}
                        isOffering={offeringIndex === index}
                        onOffer={() => setOfferingIndex(index)}
                        onInteract={bumpIdle}
                    />
                </li>
            ))}
        </ul>
    );
}

function AdvertiserOffers({
    ids,
    couriers,
    onOpen,
}: {
    ids: string[];
    couriers: MarketingAdvertiserCourier[];
    onOpen: (courierId: string) => void;
}) {
    const items = ids.flatMap((id) => couriers.find((c) => c.id === id) ?? []);

    return (
        <ul className="mx-auto grid max-w-[686px] grid-cols-1 gap-4 sm:grid-cols-2">
            {items.map((courier) => (
                <li key={courier.id}>
                    <button
                        type="button"
                        aria-haspopup="dialog"
                        onClick={() => onOpen(courier.id)}
                        className="w-full rounded-sabo-card bg-white p-3 text-start shadow-sabo-card transition-shadow hover:ring-2 hover:ring-sabo-yellow focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark"
                    >
                        <span className="flex items-start gap-3">
                            <img
                                src={courier.photo_url}
                                alt=""
                                className="size-16 shrink-0 rounded-full object-cover"
                            />
                            <span className="min-w-0">
                                <span className="block text-xl leading-none font-bold text-sabo-dark">
                                    {courier.name}
                                </span>
                                <span className="mt-2 flex items-center gap-2 text-sm text-sabo-dark">
                                    <span className="inline-flex items-center gap-1 font-bold">
                                        {courier.rating}
                                        <img
                                            src="/images/marketing/offer-star.svg"
                                            alt=""
                                            className="size-3.5"
                                        />
                                    </span>
                                    <span aria-hidden>|</span>
                                    <span className="font-light">
                                        {courier.trips}
                                    </span>
                                </span>
                            </span>
                        </span>
                        <span className="mt-3 flex items-center justify-between text-sm font-medium text-sabo-dark">
                            <span>{courier.weight_label}</span>
                            <span>
                                {t("marketing.adPreview.etaLabel")} {courier.eta}
                            </span>
                        </span>
                        <span className="mt-3 flex h-12 items-center justify-between rounded-full bg-sabo-dark ps-4 pe-4 text-white">
                            <span className="font-bold">
                                <span className="text-sm">₪</span>
                                <span className="text-xl">{courier.price}</span>
                            </span>
                            <span className="text-sm font-medium text-sabo-yellow">
                                {t("marketing.advertiserCourierProfile.toProfile")}
                            </span>
                        </span>
                    </button>
                </li>
            ))}
        </ul>
    );
}

function EarnProfile({
    profile,
}: {
    profile: NonNullable<MarketingHowItWorksStep["profile"]>;
}) {
    return (
        <div className="mx-auto max-w-[746px]">
            <div className="overflow-hidden rounded-[24px] bg-white shadow-sabo-card">
                <div className="grid gap-4 p-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] sm:p-6">
                    <div className="order-2 text-end sm:order-1">
                        <h3 className="font-marketing text-[clamp(1.75rem,3vw,2.75rem)] leading-none font-extrabold text-sabo-dark">
                            {profile.name}
                        </h3>
                        <p className="mt-3 text-sm leading-snug font-light text-sabo-dark sm:text-base">
                            {profile.bio}
                        </p>
                        <div className="mt-4 flex items-center justify-end gap-3 rounded-2xl bg-sabo-surface-muted px-3 py-2">
                            <div className="flex -space-x-2 space-x-reverse">
                                {profile.face_urls.slice(0, 3).map((url) => (
                                    <img
                                        key={url}
                                        src={url}
                                        alt=""
                                        className="size-10 rounded-full object-cover ring-2 ring-white"
                                    />
                                ))}
                                <span className="flex size-10 items-center justify-center rounded-full bg-sabo-dark text-xs font-bold text-white ring-2 ring-white">
                                    +{profile.extra_faces}
                                </span>
                            </div>
                            <div className="text-end">
                                <p className="text-2xl font-extrabold text-sabo-dark">
                                    {profile.rating}
                                </p>
                                <p className="text-xs text-sabo-dark/70">
                                    {profile.rating_count} דירוגים
                                </p>
                            </div>
                        </div>
                        <div className="mt-4 flex flex-col gap-2">
                            <span className="inline-flex items-center justify-center rounded-full bg-sabo-yellow px-6 py-3 text-sm font-medium text-sabo-dark">
                                יצירת קשר
                            </span>
                            <span className="inline-flex items-center justify-center rounded-full bg-sabo-dark px-6 py-3 text-sm font-medium text-white">
                                הזמנה לעבודה
                            </span>
                        </div>
                    </div>
                    <div className="order-1 overflow-hidden rounded-2xl bg-sabo-surface-muted sm:order-2">
                        <img
                            src={profile.photo_url}
                            alt=""
                            className="h-full max-h-[320px] w-full object-cover"
                        />
                    </div>
                </div>
                <div className="grid gap-3 border-t border-black/5 px-5 py-4 sm:grid-cols-2 sm:px-6">
                    <div className="rounded-2xl bg-sabo-surface-muted px-4 py-3 text-end">
                        <p className="text-sm font-bold text-sabo-dark">
                            {profile.joined_label}
                        </p>
                        <p className="mt-1 text-xs text-sabo-dark/70">
                            {profile.joined_date}
                        </p>
                    </div>
                    <div className="rounded-2xl bg-sabo-surface-muted px-4 py-3 text-end">
                        <p className="text-sm font-bold text-sabo-dark">
                            {profile.vehicle}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    );
}
