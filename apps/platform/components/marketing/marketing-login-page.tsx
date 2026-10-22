"use client";

import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { t } from "@/lib/i18n/he";
import type { MarketingHomePayload, MarketingHomeRoutes } from "@/types/marketing";

type MarketingLoginPageProps = {
    contact: MarketingHomePayload["contact"];
    routes: MarketingHomeRoutes;
    title: string;
};

/** Placeholder login — chrome only until the real auth UI lands. */
export function MarketingLoginPage({
    contact,
    routes,
    title,
}: MarketingLoginPageProps) {
    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            <MarketingHeader routes={routes} />
            <main
                className="mx-auto min-h-[50vh] w-full max-w-5xl px-4 py-16"
                aria-label={t("marketing.header.login")}
            />
            <MarketingFooter contact={contact} routes={routes} />
        </MarketingPageShell>
    );
}
