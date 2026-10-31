"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { Suspense, useEffect, useState, useTransition } from "react";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { Button } from "@/components/ui/button";
import {
    type CustomerSession,
    fetchSession,
    logoutSession,
    roleBadgeKey,
    setSessionToken,
} from "@/lib/auth-api";
import { t } from "@/lib/i18n/he";
import { marketingRoutes } from "@/lib/marketing-routes";

export default function DashboardPage() {
    return (
        <Suspense
            fallback={
                <p className="p-8 text-center text-sabo-gray">{t("auth.loadingSession")}</p>
            }
        >
            <DashboardInner />
        </Suspense>
    );
}

function DashboardInner() {
    const router = useRouter();
    const searchParams = useSearchParams();
    const routes = marketingRoutes();
    const [session, setSession] = useState<CustomerSession | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [pending, startTransition] = useTransition();

    useEffect(() => {
        const impersonateToken = searchParams.get("impersonate_token");
        if (impersonateToken) {
            setSessionToken(impersonateToken);
            router.replace("/dashboard");
            return;
        }

        let cancelled = false;
        (async () => {
            try {
                const next = await fetchSession();
                if (!cancelled) {
                    setSession(next);
                }
            } catch {
                if (!cancelled) {
                    router.replace("/login");
                }
            }
        })();

        return () => {
            cancelled = true;
        };
    }, [router, searchParams]);

    function onLogout() {
        startTransition(async () => {
            try {
                await logoutSession();
            } catch {
                setError(t("auth.errorGeneric"));
            }
            router.replace("/login");
        });
    }

    if (!session) {
        return (
            <MarketingPageShell title={t("auth.dashboardTitle")} cookiesHref={routes.cookies}>
                <MarketingHeader routes={routes} />
                <main className="mx-auto min-h-[40vh] px-4 py-28 text-center text-sabo-gray">
                    {t("auth.loadingSession")}
                </main>
            </MarketingPageShell>
        );
    }

    const user = session.user;
    const displayName =
        user.name || `${user.first_name} ${user.last_name}`.trim() || user.email;

    return (
        <MarketingPageShell title={t("auth.dashboardTitle")} cookiesHref={routes.cookies}>
            <MarketingHeader routes={routes} />
            <main className="mx-auto w-full max-w-2xl px-4 pb-16 pt-28 sm:pt-32">
                <h1 className="font-marketing text-3xl font-extrabold text-sabo-dark sm:text-4xl">
                    {t("auth.dashboardTitle")}
                </h1>
                <p className="mt-2 text-sm text-sabo-gray">{t("auth.dashboardPlaceholder")}</p>

                <section className="mt-8 space-y-4 rounded-[28px] bg-white p-6 shadow-sabo-card">
                    <div className="flex flex-wrap items-center gap-3">
                        <h2 className="text-xl font-bold">{displayName}</h2>
                        <span className="rounded-full bg-sabo-yellow px-3 py-1 text-xs font-semibold text-sabo-black">
                            {t(roleBadgeKey(user))}
                        </span>
                    </div>
                    <dl className="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-sabo-gray">{t("auth.email")}</dt>
                            <dd className="font-medium">{user.email || "—"}</dd>
                        </div>
                        <div>
                            <dt className="text-sabo-gray">{t("auth.phone")}</dt>
                            <dd className="font-medium">{user.phone || "—"}</dd>
                        </div>
                        <div>
                            <dt className="text-sabo-gray">{t("impersonation.publicNumber")}</dt>
                            <dd className="font-medium">{user.public_number || "—"}</dd>
                        </div>
                        <div>
                            <dt className="text-sabo-gray">{t("impersonation.status")}</dt>
                            <dd className="font-medium">
                                {user.status === "suspended"
                                    ? t("states.suspended")
                                    : t("states.active")}
                            </dd>
                        </div>
                    </dl>
                    {session.expires_at ? (
                        <p className="text-xs text-sabo-gray">
                            {t("auth.sessionExpires", {
                                date: new Date(session.expires_at).toLocaleString("he-IL"),
                            })}
                        </p>
                    ) : null}
                    {error ? (
                        <p className="text-sm text-sabo-red" role="alert">
                            {error}
                        </p>
                    ) : null}
                    <Button
                        type="button"
                        className="rounded-full bg-sabo-dark text-white hover:bg-sabo-yellow hover:text-sabo-black"
                        disabled={pending}
                        onClick={onLogout}
                    >
                        {t("navigation.logout")}
                    </Button>
                </section>
            </main>
            <MarketingFooter contact={{ email: null, phone: null }} routes={routes} />
        </MarketingPageShell>
    );
}
