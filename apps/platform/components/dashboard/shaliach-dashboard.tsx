"use client";

import {
    BottomBar,
    BTN_OUTLINE,
    BTN_PRIMARY,
    CARD,
    DashboardSlider,
    InfoGrid,
    SectionTitle,
    Soon,
    StatsCard,
    WelcomeHeader,
} from "@/components/dashboard/dashboard-parts";
import {
    BY_PUBLISHER,
    BY_TYPE,
    EXPOSURES,
    OFFERS,
    SHALIACH_PROFILE,
    SLIDES_SHALIACH,
    type ExposureRow,
    type OfferRow,
} from "@/components/dashboard/dashboard-mocks";
import { t } from "@/lib/i18n/he";
import { cn } from "@/lib/utils";

const TONE = { dark: "bg-sabo-dark text-white", yellow: "bg-sabo-yellow text-sabo-dark", red: "bg-[#ee2418] text-white", grey: "bg-[#c9c9c9] text-sabo-dark" };
const STATUS_TONE: Record<OfferRow["status"], string> = {
    approved: "bg-[#e3f3e6] text-[#1e7a34]",
    pending: "bg-[#fff3cc] text-[#8a6a00]",
    rejected: "bg-[#fde3e1] text-[#b3261e]",
};

function Publisher({ initial, tone, name, refLine }: { initial: string; tone: keyof typeof TONE; name: string; refLine: string }) {
    return (
        <div className="flex items-center gap-3">
            <span aria-hidden className={cn("flex size-10 shrink-0 items-center justify-center rounded-full font-bold", TONE[tone])}>
                {initial}
            </span>
            <div className="flex flex-col">
                <span className="text-[15px] font-medium text-sabo-dark">{name}</span>
                <span className="text-[12px] text-[#7c7878]">{refLine}</span>
            </div>
        </div>
    );
}

function Th({ children }: { children: string }) {
    return <th scope="col" className="px-3 pb-3 text-start text-[13px] font-normal text-[#7c7878]">{children}</th>;
}

function Actions({ withCancel }: { withCancel?: boolean }) {
    const base = "rounded-full border border-[#ededed] px-3 py-1.5 text-[12px] text-sabo-dark";
    return (
        <div className="flex flex-wrap gap-1.5">
            <Soon className={base}>{t("dashboard.tables.call")}</Soon>
            <Soon className={base}>{t("dashboard.tables.mail")}</Soon>
            {withCancel ? <Soon className={cn(base, "text-[#b3261e]")}>{t("dashboard.tables.cancel")}</Soon> : null}
            <Soon className={cn(base, "bg-sabo-yellow border-transparent font-medium")}>{t("dashboard.tables.goToPost")}</Soon>
        </div>
    );
}

function ExposuresTable({ rows }: { rows: ExposureRow[] }) {
    return (
        <section className={cn(CARD, "flex flex-col gap-4 px-[30px] py-7")}>
            <SectionTitle>{t("dashboard.tables.recentExposures")}</SectionTitle>
            <div className="overflow-x-auto">
                <table className="w-full min-w-[720px] border-collapse">
                    <thead>
                        <tr>
                            <Th>{t("dashboard.tables.publisher")}</Th>
                            <Th>{t("dashboard.tables.details")}</Th>
                            <Th>{t("dashboard.tables.myOffer")}</Th>
                            <Th>{t("dashboard.tables.closesIn")}</Th>
                            <Th>{t("dashboard.tables.actions")}</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((r) => (
                            <tr key={r.ref} className="border-t border-[#ededed] align-middle">
                                <td className="px-3 py-3"><Publisher initial={r.initial} tone={r.tone} name={r.publisher} refLine={r.ref} /></td>
                                <td className="px-3 py-3 text-[13px] text-sabo-dark">{r.address}<br /><span className="text-[#7c7878]">{r.exposed}</span></td>
                                <td className="px-3 py-3 text-[15px] font-medium">{r.amount} {r.amountNote ?? ""}</td>
                                <td className="px-3 py-3 text-[15px] tabular-nums">{r.countdown}{r.waiting ? <span className="block text-[12px] text-[#8a6a00]">{r.waiting}</span> : null}</td>
                                <td className="px-3 py-3"><Actions withCancel /></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <Soon className="self-start text-[15px] text-sabo-dark underline">{t("dashboard.tables.allExposures")}</Soon>
        </section>
    );
}

function OffersTable({ rows }: { rows: OfferRow[] }) {
    return (
        <section className={cn(CARD, "flex flex-col gap-4 px-[30px] py-7")}>
            <SectionTitle>{t("dashboard.tables.recentOffers")}</SectionTitle>
            <div className="overflow-x-auto">
                <table className="w-full min-w-[720px] border-collapse">
                    <thead>
                        <tr>
                            <Th>{t("dashboard.tables.publisher")}</Th>
                            <Th>{t("dashboard.tables.details")}</Th>
                            <Th>{t("dashboard.tables.myOffer")}</Th>
                            <Th>{t("dashboard.tables.status")}</Th>
                            <Th>{t("dashboard.tables.actions")}</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((r) => (
                            <tr key={r.ref} className="border-t border-[#ededed] align-middle">
                                <td className="px-3 py-3"><Publisher initial={r.initial} tone={r.tone} name={r.publisher} refLine={r.ref} /></td>
                                <td className="px-3 py-3 text-[13px] text-[#7c7878]">{r.submitted}</td>
                                <td className="px-3 py-3 text-[15px] font-medium">{r.amount}</td>
                                <td className="px-3 py-3"><span className={cn("rounded-full px-3 py-1 text-[12px] font-medium", STATUS_TONE[r.status])}>{r.statusLabel}</span></td>
                                <td className="px-3 py-3"><Actions /></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <Soon className="self-start text-[15px] text-sabo-dark underline">{t("dashboard.tables.allOffers")}</Soon>
        </section>
    );
}

export function ShaliachDashboard({ name }: { name: string }) {
    return (
        <>
            <DashboardSlider slides={SLIDES_SHALIACH} cartSrc="/images/dashboard/cart.png" />
            <section className={cn(CARD, "flex flex-col items-start gap-4 px-[30px] py-7")}>
                <WelcomeHeader name={name} />
                <InfoGrid cells={SHALIACH_PROFILE} cols="grid-cols-2 md:grid-cols-4" />
                <Soon className="text-[15px] text-sabo-dark underline">{t("dashboard.welcome.editCourier")}</Soon>
            </section>
            <StatsCard
                primary={{ title: t("dashboard.stats.byPublisher"), slices: BY_PUBLISHER }}
                secondary={{ title: t("dashboard.stats.byType"), slices: BY_TYPE }}
                filterLabel={t("dashboard.stats.filterPublisher")}
            />
            <ExposuresTable rows={EXPOSURES} />
            <OffersTable rows={OFFERS} />
            <BottomBar label={t("dashboard.bar.activeDeliveries")} count={3}>
                <Soon className={BTN_PRIMARY}>{t("dashboard.bar.goToActive")}</Soon>
                <Soon className={BTN_OUTLINE}>{t("dashboard.bar.goToAllDeliveries")}</Soon>
            </BottomBar>
        </>
    );
}
