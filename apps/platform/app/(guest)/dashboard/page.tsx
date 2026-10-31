"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { Suspense, useEffect, useState } from "react";
import { DashboardShell, type DashboardKind } from "@/components/dashboard/dashboard-shell";
import { ESEK_META, SHALIACH_META } from "@/components/dashboard/dashboard-mocks";
import { EsekDashboard } from "@/components/dashboard/esek-dashboard";
import { ShaliachDashboard } from "@/components/dashboard/shaliach-dashboard";
import {
    type CustomerSession,
    clearSessionToken,
    fetchSession,
    setSessionToken,
} from "@/lib/auth-api";
import { t } from "@/lib/i18n/he";

/** Couriers get the courier layout; business and private users share the advertiser layout. */
function dashboardKind(userType: string): DashboardKind {
    return userType === "shaliach" ? "shaliach" : "esek";
}

export default function DashboardPage() {
    return (
        <Suspense
            fallback={<p className="p-8 text-center text-sabo-gray">{t("auth.loadingSession")}</p>}
        >
            <DashboardInner />
        </Suspense>
    );
}

function DashboardInner() {
    const router = useRouter();
    const searchParams = useSearchParams();
    const [session, setSession] = useState<CustomerSession | null>(null);

    useEffect(() => {
        const impersonateToken = searchParams.get("impersonate_token");
        if (impersonateToken) {
            setSessionToken(impersonateToken);
            router.replace("/dashboard");
            return;
        }

        let cancelled = false;
        fetchSession()
            .then((next) => !cancelled && setSession(next))
            .catch(() => {
                // stale cookie: clear it first so middleware does not bounce /login back here
                clearSessionToken();
                if (!cancelled) {
                    router.replace("/login");
                }
            });

        return () => {
            cancelled = true;
        };
    }, [router, searchParams]);

    if (!session) {
        return <p className="p-8 text-center text-sabo-gray">{t("auth.loadingSession")}</p>;
    }

    const user = session.user;
    const displayName = user.name || `${user.first_name} ${user.last_name}`.trim() || user.email;
    const kind = dashboardKind(user.user_type);

    switch (kind) {
        case "shaliach":
            return (
                <DashboardShell kind={kind} user={user} displayName={displayName} meta={SHALIACH_META}>
                    <ShaliachDashboard name={displayName} />
                </DashboardShell>
            );
        case "esek":
            return (
                <DashboardShell kind={kind} user={user} displayName={displayName} meta={ESEK_META}>
                    <EsekDashboard name={displayName} />
                </DashboardShell>
            );
        default: {
            const unreachable: never = kind;
            return unreachable;
        }
    }
}
