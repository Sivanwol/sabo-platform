"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useMemo, useState, useTransition } from "react";
import { HiArrowLeft } from "react-icons/hi2";
import { OtpInput, OTP_LENGTH } from "@/components/auth/otp-input";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    type AuthGender,
    type AuthRole,
    type RegistrationSource,
    clearRegistrationDraft,
    loadRegistrationDraft,
    saveRegisterDraft,
    saveRegistrationDraft,
    selectRegisterRole,
    sendRegisterCode,
    verifyRegisterCode,
} from "@/lib/auth-api";
import { t } from "@/lib/i18n/he";
import { marketingRoutes } from "@/lib/marketing-routes";
import { cn } from "@/lib/utils";

type RegistrationFlowProps = {
    initialSource: RegistrationSource;
    title: string;
    contact?: { email: string | null; phone: string | null };
};

type FormState = {
    first_name: string;
    last_name: string;
    phone: string;
    email: string;
    birth_date: string;
    gender: AuthGender | "";
    address_line: string;
    terms_accepted: boolean;
    marketing_opt_in: boolean;
};

const EMPTY: FormState = {
    first_name: "",
    last_name: "",
    phone: "",
    email: "",
    birth_date: "",
    gender: "",
    address_line: "",
    terms_accepted: false,
    marketing_opt_in: false,
};

const ROLES: Array<{
    role: AuthRole;
    titleKey: string;
    noteKey?: string;
    image: string;
}> = [
    {
        role: "shaliach",
        titleKey: "auth.roleShaliachTitle",
        image: "/images/marketing/auth/role-shaliach.svg",
    },
    {
        role: "business",
        titleKey: "auth.roleBusinessTitle",
        image: "/images/marketing/auth/role-business.svg",
    },
    {
        role: "private_person",
        titleKey: "auth.rolePrivateTitle",
        noteKey: "auth.rolePrivateNote",
        image: "/images/marketing/auth/role-private.svg",
    },
];

/** Shared 4-step passwordless registration for /register/shaliach and /register/esek. */
export function RegistrationFlow({
    initialSource,
    title,
    contact = { email: null, phone: null },
}: RegistrationFlowProps) {
    const router = useRouter();
    const routes = marketingRoutes();
    const [step, setStep] = useState(1);
    const [form, setForm] = useState<FormState>(EMPTY);
    const [otp, setOtp] = useState("");
    const [role, setRole] = useState<AuthRole>(
        initialSource === "shaliach" ? "shaliach" : "business",
    );
    const [error, setError] = useState<string | null>(null);
    const [cooldown, setCooldown] = useState(0);
    const [pending, startTransition] = useTransition();
    const [hydrated, setHydrated] = useState(false);

    useEffect(() => {
        const draft = loadRegistrationDraft(initialSource);
        if (draft) {
            setForm({
                first_name: draft.first_name,
                last_name: draft.last_name,
                phone: draft.phone,
                email: draft.email,
                birth_date: draft.birth_date,
                gender: draft.gender,
                address_line: draft.address_line,
                terms_accepted: draft.terms_accepted,
                marketing_opt_in: draft.marketing_opt_in,
            });
            setStep(Math.min(Math.max(draft.step, 1), 2));
        }
        setHydrated(true);
    }, [initialSource]);

    useEffect(() => {
        if (!hydrated || step > 2) {
            return;
        }
        saveRegistrationDraft({
            savedAt: Date.now(),
            source: initialSource,
            step,
            ...form,
        });
    }, [form, hydrated, initialSource, step]);

    useEffect(() => {
        if (cooldown <= 0) {
            return;
        }
        const id = window.setTimeout(() => setCooldown((c) => c - 1), 1000);
        return () => window.clearTimeout(id);
    }, [cooldown]);

    const stepLabel = useMemo(() => {
        if (step === 1) return t("auth.stepPersonal");
        if (step === 2) return t("auth.stepExtras");
        if (step === 3) return t("auth.stepVerify");
        return t("auth.stepSuccess");
    }, [step]);

    function patch(partial: Partial<FormState>) {
        setForm((prev) => ({ ...prev, ...partial }));
        setError(null);
    }

    function persistDraft(nextStep: number) {
        const payload = {
            source: initialSource,
            step: nextStep,
            ...form,
        };
        saveRegistrationDraft({ savedAt: Date.now(), ...payload });
        return saveRegisterDraft(payload);
    }

    function goStep1() {
        if (!form.last_name.trim()) {
            setError(t("auth.required"));
            return;
        }
        if (!form.phone.trim() && !form.email.trim()) {
            setError(t("auth.required"));
            return;
        }
        startTransition(async () => {
            try {
                await persistDraft(2);
                setStep(2);
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    function goStep2() {
        if (!form.terms_accepted) {
            setError(t("auth.termsRequired"));
            return;
        }
        startTransition(async () => {
            try {
                await persistDraft(2);
                const result = await sendRegisterCode({
                    phone: form.phone.trim(),
                    email: form.email.trim(),
                });
                setCooldown(result.cooldown_seconds || 30);
                setStep(3);
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    function resend() {
        if (cooldown > 0) {
            return;
        }
        startTransition(async () => {
            try {
                const result = await sendRegisterCode({
                    phone: form.phone.trim(),
                    email: form.email.trim(),
                });
                setCooldown(result.cooldown_seconds || 30);
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    function verifyOtp() {
        if (otp.length !== OTP_LENGTH) {
            setError(t("auth.required"));
            return;
        }
        startTransition(async () => {
            try {
                await verifyRegisterCode({
                    identifier: form.phone.trim() || form.email.trim(),
                    code: otp,
                });
                clearRegistrationDraft();
                setStep(4);
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    function submitRole() {
        startTransition(async () => {
            try {
                await selectRegisterRole(role);
                router.push("/dashboard");
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            <div className="relative overflow-hidden">
                <img
                    src="/images/marketing/auth/auth-hero.svg"
                    alt=""
                    className="pointer-events-none absolute inset-y-0 left-0 hidden h-full w-1/3 object-cover opacity-80 lg:block"
                />
                <MarketingHeader routes={routes} />
                <main className="relative z-10 mx-auto flex min-h-[70vh] w-full max-w-xl flex-col px-4 pb-16 pt-28 sm:pt-32">
                    <p className="mb-2 text-sm font-medium text-sabo-gray">{stepLabel}</p>
                    <h1 className="font-marketing text-3xl font-extrabold text-sabo-dark sm:text-4xl">
                        {step === 4 ? t("auth.stepSuccessAsk") : title}
                    </h1>

                    <div className="mt-8 space-y-5 rounded-[28px] bg-white p-5 shadow-sabo-card sm:p-8">
                        {step === 1 ? (
                            <>
                                <Field
                                    id="first_name"
                                    label={t("auth.firstName")}
                                    value={form.first_name}
                                    onChange={(v) => patch({ first_name: v })}
                                />
                                <Field
                                    id="last_name"
                                    label={`${t("auth.lastName")}*`}
                                    value={form.last_name}
                                    onChange={(v) => patch({ last_name: v })}
                                    required
                                />
                                <Field
                                    id="phone"
                                    label={t("auth.phone")}
                                    value={form.phone}
                                    onChange={(v) => patch({ phone: v })}
                                    placeholder={t("auth.phonePlaceholder")}
                                    inputMode="tel"
                                />
                                <Field
                                    id="email"
                                    label={t("auth.email")}
                                    value={form.email}
                                    onChange={(v) => patch({ email: v })}
                                    placeholder={t("auth.emailPlaceholder")}
                                    type="email"
                                />
                                <RoundNext onClick={goStep1} disabled={pending} />
                            </>
                        ) : null}

                        {step === 2 ? (
                            <>
                                <Field
                                    id="birth_date"
                                    label={t("auth.birthDate")}
                                    value={form.birth_date}
                                    onChange={(v) => patch({ birth_date: v })}
                                    type="date"
                                />
                                <div className="space-y-2">
                                    <Label>{t("auth.gender")}</Label>
                                    <div className="flex flex-wrap gap-2">
                                        {(
                                            [
                                                ["male", "auth.genderMale"],
                                                ["female", "auth.genderFemale"],
                                                ["other", "auth.genderOther"],
                                            ] as const
                                        ).map(([value, key]) => (
                                            <button
                                                key={value}
                                                type="button"
                                                onClick={() => patch({ gender: value })}
                                                className={cn(
                                                    "rounded-full px-4 py-2 text-sm font-medium",
                                                    form.gender === value
                                                        ? "bg-sabo-yellow text-sabo-black"
                                                        : "bg-sabo-surface-muted text-sabo-black",
                                                )}
                                            >
                                                {t(key)}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                                <Field
                                    id="address_line"
                                    label={t("auth.addressLine")}
                                    value={form.address_line}
                                    onChange={(v) => patch({ address_line: v })}
                                    placeholder={t("auth.addressPlaceholder")}
                                />
                                <label className="flex items-start gap-3 text-sm leading-6">
                                    <input
                                        type="checkbox"
                                        className="mt-1 size-4"
                                        checked={form.terms_accepted}
                                        onChange={(e) =>
                                            patch({ terms_accepted: e.target.checked })
                                        }
                                    />
                                    <span>
                                        {t("auth.termsAccept")}{" "}
                                        <Link
                                            href={routes.terms}
                                            className="underline underline-offset-2"
                                        >
                                            {t("external.terms")}
                                        </Link>
                                    </span>
                                </label>
                                <label className="flex items-start gap-3 text-sm leading-6">
                                    <input
                                        type="checkbox"
                                        className="mt-1 size-4"
                                        checked={form.marketing_opt_in}
                                        onChange={(e) =>
                                            patch({ marketing_opt_in: e.target.checked })
                                        }
                                    />
                                    <span>{t("auth.marketingOptIn")}</span>
                                </label>
                                <div className="flex items-center justify-between gap-3 pt-2">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        onClick={() => setStep(1)}
                                        disabled={pending}
                                    >
                                        {t("auth.backStep")}
                                    </Button>
                                    <RoundNext onClick={goStep2} disabled={pending} />
                                </div>
                            </>
                        ) : null}

                        {step === 3 ? (
                            <>
                                <p className="text-sm text-sabo-gray">{t("auth.otpDescription")}</p>
                                <OtpInput
                                    value={otp}
                                    onChange={(code) => {
                                        setOtp(code);
                                        setError(null);
                                    }}
                                    label={t("auth.otpLabel")}
                                    disabled={pending}
                                />
                                <Button
                                    type="button"
                                    className="h-12 w-full rounded-full bg-sabo-yellow text-base font-semibold text-sabo-black hover:bg-sabo-black hover:text-white"
                                    disabled={pending || otp.length !== OTP_LENGTH}
                                    onClick={verifyOtp}
                                >
                                    {t("auth.verifyEmailCode")}
                                </Button>
                                <button
                                    type="button"
                                    className="w-full text-sm text-sabo-gray underline-offset-2 hover:underline disabled:opacity-50"
                                    disabled={pending || cooldown > 0}
                                    onClick={resend}
                                >
                                    {cooldown > 0
                                        ? t("auth.resendCodeIn", { seconds: cooldown })
                                        : t("auth.resendCode")}
                                </button>
                            </>
                        ) : null}

                        {step === 4 ? (
                            <>
                                <p className="rounded-2xl bg-sabo-dark px-4 py-3 text-center text-sm font-medium text-white">
                                    {t("auth.stepSuccess")}
                                </p>
                                <div className="grid gap-3 sm:grid-cols-3">
                                    {ROLES.map((item) => (
                                        <button
                                            key={item.role}
                                            type="button"
                                            onClick={() => setRole(item.role)}
                                            className={cn(
                                                "flex flex-col items-center gap-3 rounded-2xl border p-4 text-center transition",
                                                role === item.role
                                                    ? "border-sabo-yellow bg-sabo-cream shadow-sabo-card"
                                                    : "border-sabo-border bg-white",
                                            )}
                                        >
                                            <img
                                                src={item.image}
                                                alt=""
                                                width={72}
                                                height={72}
                                                className="size-16"
                                            />
                                            <span className="text-sm font-semibold leading-snug">
                                                {t(item.titleKey)}
                                            </span>
                                            {item.noteKey ? (
                                                <span className="text-xs text-sabo-gray">
                                                    {t(item.noteKey)}
                                                </span>
                                            ) : null}
                                        </button>
                                    ))}
                                </div>
                                <Button
                                    type="button"
                                    className="h-12 w-full rounded-full bg-sabo-yellow text-base font-semibold text-sabo-black hover:bg-sabo-black hover:text-white"
                                    disabled={pending}
                                    onClick={submitRole}
                                >
                                    {t("auth.chooseRole")}
                                </Button>
                            </>
                        ) : null}

                        {error ? (
                            <p className="text-center text-sm text-sabo-red" role="alert">
                                {error}
                            </p>
                        ) : null}
                    </div>
                </main>
                <MarketingFooter contact={contact} routes={routes} />
            </div>
        </MarketingPageShell>
    );
}

function Field({
    id,
    label,
    value,
    onChange,
    placeholder,
    type = "text",
    inputMode,
    required,
}: {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    type?: string;
    inputMode?: "tel" | "email" | "numeric" | "text";
    required?: boolean;
}) {
    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type={type}
                inputMode={inputMode}
                required={required}
                value={value}
                placeholder={placeholder}
                onChange={(e) => onChange(e.target.value)}
                className="h-11 rounded-xl bg-white"
            />
        </div>
    );
}

function RoundNext({ onClick, disabled }: { onClick: () => void; disabled?: boolean }) {
    return (
        <div className="flex justify-start pt-2">
            <Button
                type="button"
                aria-label={t("auth.next")}
                disabled={disabled}
                onClick={onClick}
                className="size-14 rounded-full bg-sabo-yellow text-sabo-black shadow-sabo-card hover:bg-sabo-black hover:text-white"
            >
                <HiArrowLeft className="size-6" aria-hidden />
            </Button>
        </div>
    );
}
