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

import { MarketingPillLink } from "@/components/marketing/marketing-header";
import {
    MarketingOfferCard,
    type MarketingOfferCardLabels,
} from "@/components/marketing/marketing-offer-card";
import { useModalA11y } from "@/components/marketing/use-modal-a11y";
import type { MarketingAdvertiserCourier } from "@/lib/load-marketing";
import { marketingPortraitFallback } from "@/lib/marketing-portrait";
import {
    clearOfferIdleTimer,
    restartOfferIdleTimer,
} from "@/lib/offer-idle";
import { cn } from "@/lib/utils";
import type {
    MarketingHowItWorksAd,
    MarketingHowItWorksStep,
    MarketingHomeRoutes,
} from "@/types/marketing";

const REVIEWER_FACES = [
    "/images/marketing/how/face-reviewer-1.png",
    "/images/marketing/how/face-reviewer-2.png",
    "/images/marketing/how/face-reviewer-3.png",
] as const;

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
                            {step.key === "earn" ? (
                                <EarnProfile
                                    profile={
                                        chosenCourier
                                            ? {
                                                  name: chosenCourier.name,
                                                  bio: chosenCourier.bio,
                                                  rating: Number(chosenCourier.rating),
                                                  rating_count: chosenCourier.rating_count,
                                                  extra_faces: chosenCourier.extra_faces,
                                                  vehicle: chosenCourier.vehicle_label,
                                                  joined_label: chosenCourier.joined_label,
                                                  joined_date: chosenCourier.joined_date,
                                                  photo_url:
                                                      chosenCourier.profile_image_url ||
                                                      chosenCourier.photo_url,
                                                  face_urls:
                                                      chosenCourier.face_urls.length > 0
                                                          ? chosenCourier.face_urls
                                                          : [...REVIEWER_FACES],
                                              }
                                            : step.profile
                                    }
                                    registerHref={registerHref}
                                    onOpenProfile={
                                        chosenCourier && advertiser
                                            ? () =>
                                                  advertiser.onOpenCourier(
                                                      chosenCourier.id,
                                                  )
                                            : undefined
                                    }
                                />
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
    const lowestPrice = items.reduce<number | null>((min, courier) => {
        const price = Number(courier.price);
        if (!Number.isFinite(price)) {
            return min;
        }
        return min === null || price < min ? price : min;
    }, null);

    return (
        <ul className="mx-auto grid max-w-[686px] grid-cols-1 justify-items-center gap-x-[26px] gap-y-[14px] sm:grid-cols-2">
            {items.map((courier) => {
                const isLowest =
                    lowestPrice !== null && Number(courier.price) === lowestPrice;

                return (
                    <li key={courier.id} className="w-full max-w-[341px]">
                        <button
                            type="button"
                            aria-haspopup="dialog"
                            onClick={() => onOpen(courier.id)}
                            className="relative flex min-h-[262px] w-full flex-col rounded-[25px] bg-[#f8f8f8] p-3 text-start shadow-sabo-card transition-shadow hover:ring-2 hover:ring-sabo-yellow focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark"
                        >
                            {isLowest ? (
                                <span className="absolute start-0 top-0 rounded-ee-[18px] rounded-ss-[25px] bg-sabo-dark px-3 py-1.5 text-[14px] font-light text-[#f8f8f8]">
                                    {t("marketing.advertiserAdPreview.lowestPrice")}
                                </span>
                            ) : null}
                            <span className="flex items-start gap-3 pt-1">
                                <img
                                    src={courier.photo_url}
                                    alt=""
                                    onError={marketingPortraitFallback}
                                    className="size-[75px] shrink-0 rounded-full object-cover"
                                />
                                <span className="min-w-0 pt-1">
                                    <span className="block text-[22px] leading-none font-bold text-sabo-dark">
                                        {courier.name}
                                    </span>
                                    <span className="mt-2 flex flex-wrap items-center gap-2 text-[18px] leading-none text-black">
                                        <span className="inline-flex items-center gap-1 font-bold text-sabo-dark">
                                            <span>{courier.rating}</span>
                                            <img
                                                src="/images/marketing/offer-star.svg"
                                                alt=""
                                                className="h-[15px] w-[15px]"
                                            />
                                        </span>
                                        <span className="h-4 w-px bg-black/40" aria-hidden />
                                        <span className="font-light">{courier.trips}</span>
                                    </span>
                                </span>
                            </span>

                            <span className="my-3 h-px bg-black/15" aria-hidden />

                            <span className="flex items-center justify-between gap-1">
                                <img
                                    src="/images/marketing/offer-vehicle.svg"
                                    alt=""
                                    className="h-[43px] w-[42px] shrink-0"
                                />
                                <span className="h-10 w-px bg-black/20" aria-hidden />
                                <span className="text-center text-black">
                                    <span className="block text-[18px] leading-none font-medium">
                                        {courier.weight_label}
                                    </span>
                                    <span className="mt-1 block text-[8px] leading-none font-light">
                                        {t("marketing.adPreview.capacityLabel")}
                                    </span>
                                </span>
                                <span className="h-10 w-px bg-black/20" aria-hidden />
                                <span className="text-center text-black">
                                    <span className="block leading-none font-medium">
                                        <span className="text-[14px]">עד </span>
                                        <span className="text-[18px]">{courier.eta}</span>
                                    </span>
                                    <span className="mt-1 block text-[8px] leading-none font-light">
                                        {t("marketing.adPreview.etaLabel")}
                                    </span>
                                </span>
                            </span>

                            <span className="mt-auto flex h-[58px] items-center justify-between rounded-full bg-sabo-dark ps-4 pe-1.5 text-white">
                                <span className="leading-none font-bold">
                                    <span className="text-[18px]">₪</span>
                                    <span className="text-[25px]">{courier.price}</span>
                                </span>
                                <span className="flex size-11 items-center justify-center rounded-full bg-sabo-yellow">
                                    <img
                                        src="/images/marketing/offer-arrow.svg"
                                        alt=""
                                        className="h-[15px] w-[22px]"
                                    />
                                </span>
                            </span>
                        </button>
                    </li>
                );
            })}
        </ul>
    );
}

type EarnProfileData = {
    name: string;
    bio: string;
    rating: number;
    rating_count: number;
    extra_faces: number;
    vehicle: string;
    joined_label: string;
    joined_date: string;
    photo_url: string;
    face_urls: string[];
};

/** Figma 532:1413 — compact choose-courier card (not the full profile). */
function EarnProfile({
    profile,
    registerHref,
    onOpenProfile,
}: {
    profile?: EarnProfileData | null;
    registerHref: string;
    onOpenProfile?: () => void;
}) {
    if (!profile) {
        return null;
    }

    const faces =
        profile.face_urls.length > 0 ? profile.face_urls : [...REVIEWER_FACES];

    return (
        <div className="mx-auto max-w-[746px]">
            <button
                type="button"
                onClick={onOpenProfile}
                className={cn(
                    "w-full overflow-hidden rounded-[15px] bg-[#f8f8f8] text-start shadow-sabo-card",
                    onOpenProfile
                        ? "cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark"
                        : "cursor-default",
                )}
            >
                <div className="grid gap-4 p-5 sm:grid-cols-[minmax(0,325px)_minmax(0,1fr)] sm:p-6">
                    <div className="order-2 text-end sm:order-1">
                        <h3 className="font-marketing text-[clamp(1.75rem,3vw,2.375rem)] leading-[1.5] font-extrabold tracking-tight text-sabo-dark">
                            {profile.name}
                        </h3>
                        <p className="mt-3 text-[13.64px] leading-[1.2] font-light text-sabo-dark">
                            {profile.bio}
                        </p>
                        <div className="mt-4 flex items-center justify-between gap-3 rounded-[15px] bg-[#fff7eb] px-3 py-3">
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
                                    +{profile.extra_faces}
                                </span>
                            </div>
                            <div className="text-end">
                                <p className="inline-flex items-center gap-1 text-[40px] leading-none font-bold text-sabo-dark">
                                    {profile.rating}
                                    <img
                                        src="/images/marketing/offer-star.svg"
                                        alt=""
                                        className="size-[26px]"
                                    />
                                </p>
                                <p className="mt-1 text-[18px] font-light text-sabo-dark">
                                    {profile.rating_count} דירוגים
                                </p>
                            </div>
                        </div>
                        <div className="mt-4 flex flex-col gap-3">
                            <a
                                href={registerHref}
                                onClick={(event) => event.stopPropagation()}
                                className="inline-flex h-[62px] items-center justify-center rounded-full bg-sabo-dark text-[20px] font-medium text-white hover:bg-sabo-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow"
                            >
                                יצירת קשר
                            </a>
                            <a
                                href={registerHref}
                                onClick={(event) => event.stopPropagation()}
                                className="inline-flex h-[62px] items-center justify-center rounded-full bg-sabo-yellow text-[20px] font-medium text-sabo-dark hover:bg-sabo-black hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark"
                            >
                                הזמנה לעבודה
                            </a>
                        </div>
                    </div>
                    <div className="order-1 overflow-hidden rounded-[24px] bg-sabo-surface-muted sm:order-2">
                        <img
                            src={profile.photo_url}
                            alt=""
                            onError={marketingPortraitFallback}
                            className="aspect-[325/405] max-h-[405px] w-full object-cover"
                        />
                    </div>
                </div>
            </button>

            <div
                dir="ltr"
                className="relative mx-auto mt-4 flex max-w-[516px] items-stretch justify-center"
            >
                <div className="flex min-h-[71px] flex-1 items-center gap-3 rounded-s-full bg-[#f3f4f5] pe-6 ps-3">
                    <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-white">
                        <img
                            src="/images/marketing/seniority-bars.svg"
                            alt=""
                            className="h-6 w-[23px]"
                        />
                    </span>
                    <div className="text-end" dir="rtl">
                        <p className="text-[20px] leading-none font-medium text-sabo-dark">
                            {profile.joined_label}
                        </p>
                        <p className="mt-1 text-[12px] leading-none font-light text-sabo-dark">
                            {profile.joined_date}
                        </p>
                    </div>
                </div>
                <div className="absolute top-1/2 left-1/2 z-10 flex size-[50px] -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-sabo-red shadow-sabo-card">
                    <img
                        src="/images/marketing/offer-arrow.svg"
                        alt=""
                        className="h-3.5 w-5 brightness-0 invert"
                    />
                </div>
                <div className="flex min-h-[71px] flex-1 items-center justify-end gap-3 rounded-e-full bg-sabo-red pe-3 ps-6 text-white">
                    <p
                        dir="rtl"
                        className="text-end text-[20px] leading-tight font-medium whitespace-pre-line"
                    >
                        {profile.vehicle.includes("\n")
                            ? profile.vehicle
                            : profile.vehicle.replace(" עד ", "\nעד ")}
                    </p>
                    <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#f3f4f5]">
                        <img
                            src="/images/marketing/bus-mini.svg"
                            alt=""
                            className="size-[35px]"
                        />
                    </span>
                </div>
            </div>
        </div>
    );
}
