"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import type { ReactNode } from "react";
import { HiOutlineEnvelope, HiOutlineUser } from "react-icons/hi2";
import { Soon } from "@/components/dashboard/dashboard-parts";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { type CustomerUser, logoutAndLeave } from "@/lib/auth-api";
import { t } from "@/lib/i18n/he";
import { marketingRoutes } from "@/lib/marketing-routes";
import { cn } from "@/lib/utils";

export type DashboardKind = "shaliach" | "esek";

type ShellProps = {
    kind: DashboardKind;
    user: CustomerUser;
    displayName: string;
    meta: { rating: string; deliveries: number; lastLogin: string; credit?: number };
    children: ReactNode;
};

const NAV_LINK = "text-[20px] font-light text-sabo-dark hover:underline focus-visible:underline";

function SidebarMenu({ kind }: { kind: DashboardKind }) {
    const items =
        kind === "shaliach"
            ? ["history", "editAccount", "systemPayments"]
            : ["history", "receipts", "payments", "editAccount"];

    return (
        <nav aria-label={t("dashboard.sidebar.main")} className="flex w-full flex-col gap-2">
            <Link
                href="/dashboard"
                aria-current="page"
                className="rounded-full bg-sabo-yellow px-5 py-3 text-[15px] font-medium text-sabo-dark"
            >
                {t("dashboard.sidebar.main")}
            </Link>
            {items.map((key) => (
                <Soon
                    key={key}
                    className="rounded-full px-5 py-3 text-start text-[15px] text-sabo-dark hover:bg-[#f3f4f5]"
                >
                    {t(`dashboard.sidebar.${key}`)}
                </Soon>
            ))}
        </nav>
    );
}

function Sidebar({ kind, user, displayName, meta }: Omit<ShellProps, "children">) {
    const number =
        kind === "shaliach"
            ? t("dashboard.sidebar.courierNumber", { number: user.public_number || "—" })
            : t("dashboard.sidebar.advertiserNumber", { number: user.public_number || "—" });
    const avatar =
        kind === "shaliach"
            ? "/images/dashboard/avatar-shaliach.png"
            : "/images/dashboard/avatar-esek.png";
    const firstName = user.first_name || displayName;

    return (
        <aside className="flex w-full shrink-0 flex-col items-start gap-5 lg:w-[300px]">
            <p className="text-[13px] leading-5 text-[#7c7878]">
                {t("dashboard.sidebar.lastLogin", { date: meta.lastLogin })}
                <br />
                {number}
            </p>
            <div className="flex w-full flex-col items-center gap-2">
                <img
                    src={avatar}
                    alt=""
                    className="size-[112px] rounded-full object-cover"
                />
                <Soon className="text-[13px] text-[#7c7878] underline">
                    {t("dashboard.sidebar.editPhoto")}
                </Soon>
                <p className="text-xl font-bold text-sabo-dark">
                    {t("dashboard.sidebar.greeting", { name: firstName })}
                </p>
                <p className="text-[13px] text-[#7c7878]">
                    {t("dashboard.sidebar.ratingLine", {
                        rating: meta.rating,
                        count: meta.deliveries,
                    })}
                </p>
            </div>
            <SidebarMenu kind={kind} />
            <div className="flex w-full flex-col gap-1 rounded-[22px] bg-sabo-dark px-5 py-4 text-white">
                <span className="text-[13px] text-white/70">{t("dashboard.sidebar.subscription")}</span>
                <span className="text-lg font-bold">
                    {kind === "shaliach"
                        ? t("dashboard.sidebar.basicCourier")
                        : t("dashboard.sidebar.basicBusiness")}
                </span>
                <Soon className="mt-1 self-start text-[13px] text-sabo-yellow underline">
                    {t("dashboard.sidebar.changeSubscription")}
                </Soon>
            </div>
        </aside>
    );
}

function Header({ kind, credit }: { kind: DashboardKind; credit?: number }) {
    const router = useRouter();

    return (
        <header className="relative mx-auto w-full max-w-[1415px] rounded-[25px] bg-white px-6 py-5 shadow-[0_0_9.8px_rgba(92,123,185,0.25)] sm:px-[68px]">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div className="flex flex-wrap items-center gap-x-[29px] gap-y-2">
                    <Link href="/" aria-label="SABO">
                        <img src="/images/marketing/logo-mark.png" alt="SABO" className="h-[45px] w-auto" />
                    </Link>
                    <nav aria-label={t("dashboard.nav.activity")} className="flex flex-wrap items-center gap-x-[29px] gap-y-1">
                        <Link href="/" className={NAV_LINK}>
                            {t("dashboard.nav.home")}
                        </Link>
                        <Link href="/dashboard" aria-current="page" className={cn(NAV_LINK, "font-medium")}>
                            {t("dashboard.nav.activity")}
                        </Link>
                        <Soon className={NAV_LINK}>{t("dashboard.nav.deliveries")}</Soon>
                        <Soon className={NAV_LINK}>{t("dashboard.nav.ratings")}</Soon>
                    </nav>
                </div>
                <div className="flex items-center gap-3">
                    {kind === "esek" && credit !== undefined ? (
                        <Soon className="flex items-center gap-2 rounded-full bg-[#f3f4f5] px-4 py-2.5 text-sm text-sabo-dark">
                            {t("dashboard.nav.credit", { amount: credit })}
                            <span className="text-[#7c7878]">|</span>
                            <span className="underline">{t("dashboard.nav.topUp")}</span>
                        </Soon>
                    ) : null}
                    <Soon
                        label={t("dashboard.nav.profile")}
                        className="flex size-[62px] items-center justify-center rounded-full bg-sabo-yellow"
                    >
                        <HiOutlineUser className="size-6" aria-hidden />
                    </Soon>
                    <Soon
                        label={t("dashboard.nav.messages")}
                        className="flex size-[62px] items-center justify-center rounded-full bg-sabo-dark text-white"
                    >
                        <HiOutlineEnvelope className="size-6" aria-hidden />
                        <span
                            aria-hidden
                            className="absolute -right-0.5 -top-0.5 flex size-5 items-center justify-center rounded-full bg-[#ee2418] text-[11px] font-bold"
                        >
                            2
                        </span>
                    </Soon>
                </div>
            </div>
            <button
                type="button"
                onClick={() => void logoutAndLeave(router, "/")}
                className="absolute left-6 top-full flex h-[53px] w-[123px] items-center justify-center rounded-b-[15px] bg-[#ee2418] text-[17px] font-medium text-white hover:bg-[#d41f14] focus-visible:outline-2 focus-visible:outline-sabo-dark sm:left-[30px]"
            >
                {t("dashboard.nav.logout")}
            </button>
        </header>
    );
}

export function DashboardShell({ kind, user, displayName, meta, children }: ShellProps) {
    const routes = marketingRoutes();

    return (
        <MarketingPageShell title={t("auth.dashboardTitle")} cookiesHref={routes.cookies}>
            <div className="relative min-h-svh bg-[#f9f9f9]">
                <div aria-hidden className="absolute inset-x-0 top-[66px] h-[686px] overflow-hidden rounded-b-[25px]">
                    <img
                        src="/images/dashboard/header.png"
                        alt=""
                        className="size-full object-cover object-bottom"
                    />
                    <div className="absolute inset-x-0 top-0 h-[299px] bg-gradient-to-b from-[#e3e1dd] to-transparent" />
                </div>
                <div className="relative px-4 pt-[51px] sm:px-6 lg:px-[49px]">
                    <Header kind={kind} credit={meta.credit} />
                    <main className="mx-auto mt-[100px] flex w-full max-w-[1378px] flex-col gap-10 rounded-[25px] bg-white p-5 shadow-[0_0_9.8px_rgba(92,123,185,0.15)] sm:p-10 lg:flex-row">
                        <Sidebar kind={kind} user={user} displayName={displayName} meta={meta} />
                        <div className="flex min-w-0 flex-1 flex-col gap-9">{children}</div>
                    </main>
                </div>
                <div className="mt-16">
                    <MarketingFooter contact={{ email: null, phone: null }} routes={routes} />
                </div>
            </div>
        </MarketingPageShell>
    );
}
