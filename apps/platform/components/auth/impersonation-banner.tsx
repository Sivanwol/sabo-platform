"use client";

import { useCallback, useEffect, useState, useTransition, type ReactNode } from "react";
import { HiOutlineUserCircle, HiXMark } from "react-icons/hi2";
import { useModalA11y } from "@/components/marketing/use-modal-a11y";
import { Button } from "@/components/ui/button";
import {
    type CustomerSession,
    authApiConfigured,
    fetchSession,
    getSessionToken,
    roleBadgeKey,
    stopImpersonation,
    suspendImpersonatedUser,
} from "@/lib/auth-api";
import { t } from "@/lib/i18n/he";

function leaveTo(returnUrl: string | undefined) {
    window.close();
    window.setTimeout(() => {
        window.location.assign(returnUrl || "/admin/users");
    }, 150);
}

/** Top bar + user card when staff is impersonating a customer session. */
export function ImpersonationBanner() {
    const [session, setSession] = useState<CustomerSession | null>(null);
    const [open, setOpen] = useState(false);
    const [reason, setReason] = useState("");
    const [error, setError] = useState<string | null>(null);
    const [pending, startTransition] = useTransition();
    const dialogRef = useModalA11y<HTMLDivElement>(open, () => setOpen(false));

    const refresh = useCallback(async () => {
        if (!authApiConfigured() || !getSessionToken()) {
            setSession(null);
            return;
        }
        try {
            const next = await fetchSession();
            setSession(next.impersonation?.active ? next : null);
        } catch {
            setSession(null);
        }
    }, []);

    useEffect(() => {
        void refresh();
    }, [refresh]);

    if (!session?.impersonation?.active || !session.impersonation.impersonated) {
        return null;
    }

    const { impersonated, impersonator, return_url: returnUrl } = session.impersonation;
    const roleLabel = t(roleBadgeKey(impersonated));

    function onExit() {
        startTransition(async () => {
            try {
                const result = await stopImpersonation();
                leaveTo(result.return_url || returnUrl);
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    function onSuspend() {
        startTransition(async () => {
            try {
                const result = await suspendImpersonatedUser({
                    reason,
                    reason_category: "other",
                });
                leaveTo(result.return_url || returnUrl);
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    return (
        <>
            <div
                className="sticky top-0 z-[200] flex flex-wrap items-center justify-between gap-3 bg-sabo-dark px-4 py-2 text-sm text-white"
                role="status"
            >
                <button
                    type="button"
                    className="flex min-w-0 flex-1 items-center gap-3 text-start hover:opacity-90"
                    onClick={() => setOpen(true)}
                    aria-label={t("impersonation.openCard")}
                >
                    <HiOutlineUserCircle className="size-6 shrink-0" aria-hidden />
                    <span className="min-w-0 truncate">
                        <strong>{t("impersonation.actingAs")}:</strong>{" "}
                        {impersonated.name ||
                            `${impersonated.first_name} ${impersonated.last_name}`.trim()}{" "}
                        · {roleLabel}
                        {impersonated.phone ? ` · ${impersonated.phone}` : null}
                        {impersonated.public_number
                            ? ` · #${impersonated.public_number}`
                            : null}
                        {impersonator ? (
                            <>
                                {" "}
                                · {t("impersonation.staffActor")}: {impersonator.name}
                            </>
                        ) : null}
                    </span>
                </button>
                <div className="flex shrink-0 items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        className="h-8 rounded-full border-white/40 bg-transparent px-3 text-white hover:bg-white hover:text-sabo-dark"
                        onClick={() => setOpen(true)}
                    >
                        {t("impersonation.openCard")}
                    </Button>
                    <Button
                        type="button"
                        className="h-8 rounded-full bg-sabo-yellow px-3 text-sabo-black hover:bg-white"
                        disabled={pending}
                        onClick={onExit}
                    >
                        {t("impersonation.exit")}
                    </Button>
                </div>
            </div>

            {open ? (
                <div className="fixed inset-0 z-[210] flex items-center justify-center bg-black/50 p-4">
                    <div
                        ref={dialogRef}
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="impersonation-card-title"
                        tabIndex={-1}
                        className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-5 text-sabo-black shadow-2xl"
                    >
                        <div className="mb-4 flex items-start justify-between gap-3">
                            <h2
                                id="impersonation-card-title"
                                className="text-lg font-bold"
                                data-autofocus
                            >
                                {t("impersonation.cardTitle")}
                            </h2>
                            <button
                                type="button"
                                className="rounded-full p-1 hover:bg-sabo-surface-muted"
                                aria-label={t("actions.close")}
                                onClick={() => setOpen(false)}
                            >
                                <HiXMark className="size-5" />
                            </button>
                        </div>

                        <dl className="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <Item label={t("auth.fullName")}>
                                {`${impersonated.first_name} ${impersonated.last_name}`.trim() ||
                                    impersonated.name}
                            </Item>
                            <Item label={t("impersonation.publicNumber")}>
                                {impersonated.public_number || "—"}
                            </Item>
                            <Item label={t("auth.accountType")}>{roleLabel}</Item>
                            <Item label={t("impersonation.status")}>
                                {impersonated.status === "suspended"
                                    ? t("states.suspended")
                                    : t("states.active")}
                            </Item>
                            <Item label={t("auth.phone")}>{impersonated.phone || "—"}</Item>
                            <Item label={t("auth.email")}>{impersonated.email || "—"}</Item>
                            <Item label={t("auth.birthDate")}>
                                {impersonated.birth_date || "—"}
                            </Item>
                            <Item label={t("auth.gender")}>{impersonated.gender || "—"}</Item>
                            <Item label={t("auth.addressLine")}>
                                {impersonated.address_line || "—"}
                            </Item>
                            <Item label={t("impersonation.createdAt")}>
                                {impersonated.created_at
                                    ? new Date(impersonated.created_at).toLocaleString("he-IL")
                                    : "—"}
                            </Item>
                            {impersonator ? (
                                <Item label={t("impersonation.staffActor")}>
                                    {impersonator.name} ({impersonator.email})
                                </Item>
                            ) : null}
                        </dl>

                        <p className="mt-4 text-xs text-sabo-gray">
                            {t("impersonation.auditWarning")}
                        </p>

                        <div className="mt-4 space-y-2">
                            <label className="block text-sm font-medium" htmlFor="suspend-reason">
                                {t("impersonation.suspendReason")}
                            </label>
                            <textarea
                                id="suspend-reason"
                                value={reason}
                                onChange={(e) => setReason(e.target.value)}
                                rows={2}
                                className="w-full rounded-xl border border-sabo-border px-3 py-2 text-sm"
                            />
                        </div>

                        {error ? (
                            <p className="mt-3 text-sm text-sabo-red" role="alert">
                                {error}
                            </p>
                        ) : null}

                        <div className="mt-5 flex flex-wrap gap-2">
                            <Button
                                type="button"
                                className="rounded-full bg-sabo-red text-white hover:bg-sabo-dark"
                                disabled={pending}
                                onClick={onSuspend}
                            >
                                {t("impersonation.suspendConfirm")}
                            </Button>
                            <Button
                                type="button"
                                className="rounded-full bg-sabo-yellow text-sabo-black hover:bg-sabo-black hover:text-white"
                                disabled={pending}
                                onClick={onExit}
                            >
                                {t("impersonation.exitReturn")}
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                disabled={pending}
                                onClick={() => setOpen(false)}
                            >
                                {t("actions.close")}
                            </Button>
                        </div>
                    </div>
                </div>
            ) : null}
        </>
    );
}

function Item({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div>
            <dt className="text-xs text-sabo-gray">{label}</dt>
            <dd className="font-medium break-words">{children}</dd>
        </div>
    );
}
