"use client";

import Link from "next/link";
import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { useEffect, useMemo, useRef, useState } from "react";
import { t } from "@/lib/i18n/he";

import { CourierProfileDialog } from "@/components/marketing/courier-profile-dialog";
import {
    CourierCardRing,
    nextCourierIndex,
} from "@/components/marketing/marketing-courier-carousel";
import { MarketingPager } from "@/components/marketing/marketing-pager";
import { useModalA11y } from "@/components/marketing/use-modal-a11y";
import { CityCombobox } from "@/components/ui/city-combobox";
import {
    courierStats,
    filterCouriers,
    nearestCity,
} from "@/lib/advertiser-courier-search";
import type {
    MarketingAdvertiserCourier,
    MarketingVehicleType,
} from "@/lib/load-marketing";
import { cn } from "@/lib/utils";

type City = { id: number; name: string; lat: number | null; lng: number | null };

type MarketingAdvertiserCouriersProps = {
    cities: City[];
    couriers: MarketingAdvertiserCourier[];
    vehicleTypes: MarketingVehicleType[];
    intervalSeconds: number;
    registerHref: string;
};

const PILL =
    "flex h-[74px] w-full items-center justify-between rounded-full px-8 text-2xl font-medium text-sabo-black shadow-sabo-card focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark md:h-[90px] md:text-[32px] lg:h-[110px] lg:text-[39px]";

const STATS = [
    { label: "activeCouriersLabel", value: "count" },
    { label: "averageRatingLabel", value: "rating" },
    { label: "activeCitiesLabel", value: "cities" },
] as const;

/** Figma 386:3532 + 456:1268: city pill (opens a search modal), vehicle multi-select, nearest-city lookup, carousel. */
export function MarketingAdvertiserCouriers({
    cities,
    couriers,
    vehicleTypes,
    intervalSeconds,
    registerHref,
}: MarketingAdvertiserCouriersProps) {
    const reduceMotion = useReducedMotion();
    const [city, setCity] = useState<City | null>(null);
    const [vehicleIds, setVehicleIds] = useState<string[]>([]);
    const [searchOpen, setSearchOpen] = useState(false);
    const [profileId, setProfileId] = useState<string | null>(null);
    const [activeIndex, setActiveIndex] = useState(0);
    const [locationNote, setLocationNote] = useState("");

    const found = useMemo(
        () => filterCouriers(couriers, { cityName: city?.name ?? "", vehicleIds }),
        [couriers, city, vehicleIds],
    );
    const stats = courierStats(found);
    const safeIndex = found.length === 0 ? 0 : activeIndex % found.length;
    const profileCourier = couriers.find((courier) => courier.id === profileId) ?? null;
    const intervalMs = Math.max(5, intervalSeconds) * 1000;

    useEffect(() => {
        if (found.length <= 1 || reduceMotion) {
            return;
        }

        const timer = window.setInterval(
            () => setActiveIndex((current) => nextCourierIndex(current, found.length)),
            intervalMs,
        );

        return () => window.clearInterval(timer);
    }, [found.length, intervalMs, reduceMotion]);

    const applyCity = (next: City | null) => {
        setCity(next);
        setActiveIndex(0);
        setLocationNote("");
    };

    const toggleVehicle = (id: string) => {
        setActiveIndex(0);
        setVehicleIds((current) =>
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    };

    const clearFilters = () => {
        applyCity(null);
        setVehicleIds([]);
    };

    const locate = () => {
        if (!("geolocation" in navigator)) {
            setLocationNote(t("marketing.advertiserCitySearch.locationDenied"));

            return;
        }

        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                const near = nearestCity(cities, coords.latitude, coords.longitude);

                if (near) {
                    applyCity(near);
                    setSearchOpen(false);
                } else {
                    setLocationNote(t("marketing.advertiserCitySearch.locationFar"));
                }
            },
            () => setLocationNote(t("marketing.advertiserCitySearch.locationDenied")),
        );
    };

    const selectedVehicles = vehicleTypes.filter((vehicle) => vehicleIds.includes(vehicle.id));
    const vehicleLabel =
        selectedVehicles.length === 0
            ? t("marketing.advertiserCitySearch.chooseVehicle")
            : selectedVehicles.length === 1
              ? selectedVehicles[0].label
              : t("marketing.advertiserCitySearch.vehiclesExtra", { count: selectedVehicles.length });

    return (
        <section
            id="couriers"
            className="bg-white px-4 pt-16 md:px-8 md:pt-24"
            aria-label={t("marketing.couriers.heading")}
        >
            <div className="mx-auto w-full max-w-[1200px] text-center">
                <h2 className="font-marketing text-3xl font-extrabold text-sabo-dark sm:text-5xl lg:text-[80px]">
                    {t("marketing.couriers.heading")}
                </h2>
                <p className="mx-auto mt-4 max-w-4xl text-lg font-light text-sabo-dark md:text-2xl lg:text-[32px]">
                    {t("marketing.couriers.subheading")}
                </p>

                <div className="mt-8 grid gap-4 md:grid-cols-2">
                    <button
                        type="button"
                        onClick={() => setSearchOpen(true)}
                        aria-haspopup="dialog"
                        className={cn(PILL, "bg-sabo-yellow")}
                    >
                        <span className="truncate">
                            {city?.name ?? t("marketing.advertiserCitySearch.chooseCity")}
                        </span>
                        <img
                            src="/images/marketing/city-search.svg"
                            alt=""
                            className="size-10 shrink-0 lg:size-11"
                        />
                    </button>
                    <VehiclePicker
                        label={vehicleLabel}
                        vehicles={vehicleTypes}
                        selectedIds={vehicleIds}
                        onToggle={toggleVehicle}
                    />
                </div>

                <button
                    type="button"
                    onClick={locate}
                    className="mx-auto mt-7 flex items-center justify-center gap-2 text-xl text-sabo-dark hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark lg:text-[25px]"
                >
                    <span>{t("marketing.advertiserCitySearch.useMyLocation")}</span>
                    <img
                        src="/images/marketing/location-map.svg"
                        alt=""
                        width={24}
                        height={24}
                    />
                </button>
                <p role="status" className="mt-2 min-h-6 text-sm text-sabo-red">
                    {searchOpen ? "" : locationNote}
                </p>
            </div>

            <div className="relative mx-auto mt-6 w-full max-w-[1438px] rounded-t-sabo-panel bg-sabo-yellow px-4 pt-[56px] pb-[78px] lg:pt-[72px]">
                <ul
                    className="flex flex-wrap items-center justify-center gap-4 lg:gap-[33px]"
                    dir="rtl"
                >
                    {STATS.map((stat) => (
                        <li
                            key={stat.label}
                            className="flex h-[71px] min-w-[218px] items-center gap-2 rounded-full bg-white ps-[2px] pe-[21px] shadow-[0_0_5.37px_rgba(92,123,185,0.25)]"
                        >
                            <span className="flex size-[67px] shrink-0 items-center justify-center rounded-full bg-white text-[29.4px] font-bold text-sabo-red drop-shadow-[0_0_1.09px_rgba(0,0,0,0.25)]">
                                {stats[stat.value]}
                            </span>
                            <span className="text-xl font-bold whitespace-nowrap text-black">
                                {t(`marketing.couriers.stats.${stat.label}`)}
                            </span>
                        </li>
                    ))}
                </ul>

                {found.length === 0 ? (
                    <div
                        role="status"
                        className="mx-auto mt-10 flex max-w-[537px] flex-col items-center gap-4 rounded-sabo-card bg-white px-6 py-12 text-center shadow-sabo-card"
                    >
                        <p className="text-xl font-bold text-sabo-dark md:text-2xl">
                            {t("marketing.advertiserCitySearch.empty")}
                        </p>
                        <button
                            type="button"
                            onClick={clearFilters}
                            className="rounded-full bg-sabo-dark px-8 py-3 text-lg font-medium text-white hover:bg-sabo-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark"
                        >
                            {t("marketing.advertiserCitySearch.clear")}
                        </button>
                    </div>
                ) : (
                    <>
                        <p className="sr-only" role="status">
                            {t("marketing.advertiserCitySearch.found", { count: found.length })}
                        </p>
                        <div className="relative mx-auto mt-[min(38px,2.5vw)] h-[660px] w-full overflow-hidden md:h-[680px]">
                            <CourierCardRing
                                items={found}
                                activeIndex={safeIndex}
                                cardSpread={600}
                                renderCard={(courier, featured) => (
                                    <AdvertiserCourierCard
                                        courier={courier}
                                        featured={featured}
                                        registerHref={registerHref}
                                        onOpenProfile={() => setProfileId(courier.id)}
                                    />
                                )}
                            />
                        </div>
                        <MarketingPager
                            className="mt-6"
                            count={found.length}
                            activeIndex={safeIndex}
                            onSelect={setActiveIndex}
                        />
                    </>
                )}
            </div>

            <CitySearchDialog
                open={searchOpen}
                cities={cities}
                initialCityId={city ? String(city.id) : ""}
                note={locationNote}
                onApply={(next) => {
                    applyCity(next);
                    setSearchOpen(false);
                }}
                onLocate={locate}
                onClose={() => setSearchOpen(false)}
            />
            <CourierProfileDialog
                courier={profileCourier}
                registerHref={registerHref}
                onClose={() => setProfileId(null)}
            />
        </section>
    );
}

function VehiclePicker({
    label,
    vehicles,
    selectedIds,
    onToggle,
}: {
    label: string;
    vehicles: MarketingVehicleType[];
    selectedIds: string[];
    onToggle: (id: string) => void;
}) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState("");
    const containerRef = useRef<HTMLDivElement>(null);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const visible = vehicles.filter((vehicle) => vehicle.label.includes(query.trim()));

    useEffect(() => {
        if (!open) {
            return;
        }

        const onPointerDown = (event: PointerEvent) => {
            if (event.target instanceof Node && !containerRef.current?.contains(event.target)) {
                setOpen(false);
            }
        };

        document.addEventListener("pointerdown", onPointerDown);

        return () => document.removeEventListener("pointerdown", onPointerDown);
    }, [open]);

    return (
        <div
            ref={containerRef}
            className="relative w-full"
            onKeyDown={(event) => {
                if (event.key === "Escape" && open) {
                    event.stopPropagation();
                    setOpen(false);
                    triggerRef.current?.focus();
                }
            }}
        >
            <button
                ref={triggerRef}
                type="button"
                onClick={() => setOpen((current) => !current)}
                aria-expanded={open}
                aria-controls="advertiser-vehicle-panel"
                className={cn(PILL, "bg-white")}
            >
                <span className="truncate">{label}</span>
                <svg
                    aria-hidden
                    viewBox="0 0 24 24"
                    className={cn("size-8 shrink-0 transition-transform", !open && "rotate-180")}
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <path d="M6 15l6-6 6 6" />
                </svg>
            </button>

            {open ? (
                <div
                    id="advertiser-vehicle-panel"
                    data-lenis-prevent
                    className="absolute inset-x-0 top-full z-30 mt-2 max-h-[min(560px,70vh)] overflow-y-auto rounded-[28px] bg-sabo-surface p-4 text-end shadow-lg sm:p-6"
                >
                    <label className="flex items-center gap-3 border-b-2 border-sabo-dark pb-2">
                        <img
                            src="/images/marketing/city-search.svg"
                            alt=""
                            className="size-6 shrink-0"
                        />
                        <input
                            type="search"
                            autoFocus
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder={t("marketing.advertiserCitySearch.searchPlaceholder")}
                            aria-label={t("marketing.advertiserCitySearch.chooseVehicle")}
                            className="min-w-0 flex-1 bg-transparent text-end text-xl font-bold text-sabo-dark outline-none placeholder:text-sabo-dark"
                        />
                    </label>
                    <ul className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        {visible.map((vehicle) => {
                            const selected = selectedIds.includes(vehicle.id);

                            return (
                                <li key={vehicle.id}>
                                    <button
                                        type="button"
                                        aria-pressed={selected}
                                        onClick={() => onToggle(vehicle.id)}
                                        className={cn(
                                            "flex min-h-[56px] w-full items-center justify-between gap-3 rounded-2xl border bg-white px-3 py-2 text-start text-base text-sabo-dark shadow-sabo-card focus-visible:outline-2 focus-visible:outline-sabo-dark",
                                            selected ? "border-sabo-yellow" : "border-transparent",
                                        )}
                                    >
                                        <span>{vehicle.label}</span>
                                        <span
                                            className={cn(
                                                "flex size-9 shrink-0 items-center justify-center rounded-lg",
                                                selected ? "bg-sabo-yellow" : "bg-sabo-surface-muted",
                                            )}
                                        >
                                            <img
                                                src={vehicle.icon_url}
                                                alt=""
                                                className="size-6"
                                                onError={(event) => {
                                                    event.currentTarget.style.visibility = "hidden";
                                                }}
                                            />
                                        </span>
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ) : null}
        </div>
    );
}

function CitySearchDialog({
    open,
    cities,
    initialCityId,
    note,
    onApply,
    onLocate,
    onClose,
}: {
    open: boolean;
    cities: City[];
    initialCityId: string;
    note: string;
    onApply: (city: City) => void;
    onLocate: () => void;
    onClose: () => void;
}) {
    const reduceMotion = useReducedMotion();
    const dialogRef = useModalA11y<HTMLDivElement>(open, onClose);
    const [cityId, setCityId] = useState(initialCityId);
    const [prevOpen, setPrevOpen] = useState(open);

    if (open !== prevOpen) {
        setPrevOpen(open);

        if (open) {
            setCityId(initialCityId);
        }
    }

    const apply = (id: string) => {
        const next = cities.find((candidate) => String(candidate.id) === id);

        if (next) {
            onApply(next);
        }
    };

    return (
        <AnimatePresence>
            {open ? (
                <motion.div
                    key="city-search"
                    className="fixed inset-0 z-50 flex items-start justify-center bg-black/45 p-4 pt-[12vh]"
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
                        aria-label={t("marketing.advertiserCitySearch.title")}
                        tabIndex={-1}
                        dir="rtl"
                        className="relative w-full max-w-[560px] rounded-[39px] bg-white p-6 shadow-[0_0_109px_rgba(0,0,0,0.15)] outline-none sm:p-10"
                        initial={reduceMotion ? false : { opacity: 0, y: 16 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={reduceMotion ? undefined : { opacity: 0, y: 16 }}
                        transition={{ duration: 0.22 }}
                        onClick={(event) => event.stopPropagation()}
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

                        <h2 className="pe-2 ps-10 font-marketing text-3xl leading-none font-extrabold text-sabo-dark sm:text-4xl">
                            {t("marketing.advertiserCitySearch.title")}
                        </h2>

                        <div className="mt-6 flex items-start gap-3">
                            <div className="min-w-0 flex-1">
                                <CityCombobox
                                    cities={cities}
                                    value={cityId}
                                    onChange={setCityId}
                                    onCommit={apply}
                                    autoFocus
                                    placeholder={t("marketing.advertiserCitySearch.chooseCity")}
                                />
                            </div>
                            <button
                                type="button"
                                onClick={() => apply(cityId)}
                                disabled={cityId === ""}
                                aria-label={t("marketing.advertiserCitySearch.searchPlaceholder")}
                                className="flex size-10 shrink-0 items-center justify-center rounded-full bg-sabo-yellow focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark disabled:opacity-40"
                            >
                                <img
                                    src="/images/marketing/city-search.svg"
                                    alt=""
                                    className="size-5"
                                />
                            </button>
                        </div>

                        <button
                            type="button"
                            onClick={onLocate}
                            className="mt-5 flex items-center gap-2 text-lg text-sabo-dark hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark"
                        >
                            <img
                                src="/images/marketing/location-map.svg"
                                alt=""
                                width={20}
                                height={20}
                            />
                            <span>{t("marketing.advertiserCitySearch.useMyLocation")}</span>
                        </button>
                        <p role="status" className="mt-2 min-h-6 text-sm text-sabo-red">
                            {note}
                        </p>
                    </motion.div>
                </motion.div>
            ) : null}
        </AnimatePresence>
    );
}

function AdvertiserCourierCard({
    courier,
    featured,
    registerHref,
    onOpenProfile,
}: {
    courier: MarketingAdvertiserCourier;
    featured: boolean;
    registerHref: string;
    onOpenProfile: () => void;
}) {
    const shipmentPreview = courier.shipment_types.slice(0, 3);

    return (
        <article
            inert={!featured}
            className={cn(
                "flex min-h-[540px] flex-col rounded-sabo-card bg-white p-5 text-end shadow-sabo-card sm:min-h-[600px] sm:p-6",
                !featured && "pointer-events-none",
            )}
        >
            <div className="flex items-start gap-3">
                <div className="min-w-0 flex-1 pt-1">
                    <h3 className="truncate text-2xl font-bold text-sabo-dark sm:text-[32px]">
                        {courier.name}
                    </h3>
                    <p className="mt-1 text-lg font-light text-sabo-dark sm:text-[22px]">
                        {courier.trips}
                    </p>
                    <div className="mt-3 flex flex-wrap items-center justify-end gap-2" dir="ltr">
                        <span className="inline-flex h-[23px] w-[59px] items-center justify-center rounded-e-full bg-sabo-dark">
                            <img src="/images/marketing/courier-rating-star.svg" alt="" />
                        </span>
                        <span className="text-sm font-bold text-sabo-dark sm:text-base">
                            {courier.rating}
                        </span>
                        <span className="text-sm font-light text-sabo-dark sm:text-base">
                            | {courier.rating_count} {t("marketing.couriers.ratings")}
                        </span>
                    </div>
                    <div className="mt-2 flex flex-wrap items-center justify-end gap-2" dir="ltr">
                        <span className="inline-flex h-[23px] w-[59px] items-center justify-center rounded-e-full bg-sabo-red">
                            <img src="/images/marketing/courier-map-pin.svg" alt="" />
                        </span>
                        <span className="text-sm font-light text-sabo-dark sm:text-base">
                            {courier.city}
                        </span>
                    </div>
                </div>
                <div className="relative h-[110px] w-[120px] shrink-0 overflow-hidden rounded-tl-[18px] rounded-br-[72px] bg-sabo-surface-muted sm:h-[130px] sm:w-[140px]">
                    <img
                        src={courier.card_image_url || courier.photo_url}
                        alt=""
                        onError={(event) => {
                            const img = event.currentTarget;
                            if (img.dataset.fallbackApplied === "1") {
                                return;
                            }
                            img.dataset.fallbackApplied = "1";
                            img.src = "/images/marketing/courier-portrait.jpg";
                        }}
                        className="absolute inset-0 size-full object-cover"
                    />
                </div>
            </div>

            <div className="my-5 h-px bg-black/15" />

            <div className="space-y-1 text-end">
                <p className="text-base font-bold text-sabo-dark sm:text-xl">
                    {t("marketing.couriers.vehicle")}
                </p>
                <p className="text-sm font-light text-sabo-dark sm:text-lg">
                    {courier.vehicle_label}
                </p>
            </div>

            <div className="my-4 h-px bg-black/15" />

            <div className="space-y-3 text-end">
                <p className="text-base font-bold text-sabo-dark sm:text-xl">
                    <span className="text-sabo-red">{courier.shipment_types.length}</span>{" "}
                    {t("marketing.couriers.shipmentTypes")}
                </p>
                <div className="flex flex-wrap justify-end gap-2">
                    {shipmentPreview.map((label) => (
                        <span
                            key={label}
                            className="inline-flex min-h-[33px] items-center rounded-full bg-[#fdf5e0] px-4 text-sm font-light text-sabo-dark sm:text-base"
                        >
                            {label}
                        </span>
                    ))}
                    {courier.shipment_types.length > shipmentPreview.length ? (
                        <span className="text-sm font-bold text-sabo-dark sm:text-base">
                            {t("marketing.couriers.andMore")}
                        </span>
                    ) : null}
                </div>
            </div>

            <div className="my-4 h-px bg-black/15" />

            <div className="space-y-1 text-end">
                <p className="text-base font-bold text-sabo-dark sm:text-xl">
                    {t("marketing.advertiserCourierProfile.workArea")}
                </p>
                <p className="text-sm font-light text-sabo-dark sm:text-lg">
                    {courier.work_area}
                </p>
            </div>

            <div className="mt-auto flex flex-col gap-3 pt-6 sm:flex-row-reverse">
                <button
                    type="button"
                    onClick={onOpenProfile}
                    aria-haspopup="dialog"
                    className="flex h-[56px] flex-1 items-center justify-center rounded-full bg-sabo-dark text-lg font-medium text-white transition-colors hover:bg-sabo-red focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark sm:h-[62px]"
                >
                    {t("marketing.advertiserCourierProfile.toProfile")}
                </button>
                <Link
                    href={registerHref}
                    className="flex h-[56px] flex-1 items-center justify-center rounded-full bg-sabo-yellow text-lg font-medium text-sabo-dark transition-colors hover:bg-sabo-black hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-dark sm:h-[62px]"
                >
                    {t("marketing.advertiserCourierProfile.invite")}
                </Link>
            </div>
        </article>
    );
}
