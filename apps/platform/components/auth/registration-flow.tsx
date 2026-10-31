"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useState, useTransition, type ReactNode } from "react";
import {
    AUTH_IMAGES,
    AuthLogo,
    AuthRegisterBackground,
    NextButton,
    PillField,
    PillInput,
    PillSelect,
    RegisterStepper,
    RoleSprite,
    RoundCheckbox,
} from "@/components/auth/auth-ui";
import { OtpInput, OTP_LENGTH } from "@/components/auth/otp-input";
import { MarketingFooterCredit } from "@/components/marketing/marketing-footer";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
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
    title: ReactNode;
    bodyKey: string;
}> = [
    {
        role: "shaliach",
        title: t("auth.roleShaliachTitle"),
        bodyKey: "auth.roleShaliachBody",
    },
    {
        role: "business",
        title: (
            <>
                {t("auth.roleBusinessTitle")}
                <br />
                {t("auth.roleBusinessTitleLine2")}
            </>
        ),
        bodyKey: "auth.roleBusinessBody",
    },
    {
        role: "private_person",
        title: t("auth.rolePrivateTitle"),
        bodyKey: "auth.rolePrivateBody",
    },
];

/** Shared 4-step passwordless registration for /register/shaliach and /register/esek. */
export function RegistrationFlow({
    initialSource,
    title,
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
    const [dateFocused, setDateFocused] = useState(false);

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

    function submitRole(next: AuthRole) {
        setRole(next);
        startTransition(async () => {
            try {
                await selectRegisterRole(next);
                router.push("/dashboard");
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    const otpUsesPhone = Boolean(form.phone.trim());
    const panelSrc = step === 3 ? AUTH_IMAGES.panelShort : AUTH_IMAGES.panelTall;

    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            <section className="relative min-h-[calc(100svh-1px)] overflow-hidden">
                <AuthRegisterBackground />

                <div className="relative z-10 mx-auto flex w-full max-w-[1200px] flex-col items-center px-4 pb-10 pt-10 lg:pt-16">
                    {step < 4 ? (
                        <>
                            <h1 className="font-marketing text-5xl font-extrabold text-sabo-dark lg:text-[80px]">
                                {t("auth.pageTitle")}
                            </h1>

                            <div className="relative mt-8 w-full max-w-[885px]">
                                <div
                                    className={cn(
                                        "relative rounded-[39px] bg-white shadow-[0_0_109px_rgba(0,0,0,0.15)]",
                                        step === 3 ? "min-h-[490px]" : "min-h-[532px]",
                                    )}
                                >
                                    {/* Dark panel (desktop) */}
                                    <img
                                        src={panelSrc}
                                        alt=""
                                        aria-hidden
                                        className="pointer-events-none absolute -top-14 end-0 hidden h-auto w-[271px] lg:block"
                                    />

                                    <div className="flex flex-col gap-6 p-6 lg:flex-row lg:items-stretch lg:p-0">
                                        {/* Mobile panel band */}
                                        <div className="flex flex-col items-center gap-4 rounded-[28px] bg-sabo-dark px-4 py-6 lg:hidden">
                                            <AuthLogo
                                                onDark
                                                symbolClassName="h-10 w-14"
                                            />
                                            <RegisterStepper
                                                step={step as 1 | 2 | 3}
                                                className="w-full max-w-[333px]"
                                            />
                                        </div>

                                        <div
                                            className={cn(
                                                "flex flex-1 flex-col",
                                                step === 3
                                                    ? "items-center px-4 py-8 lg:ms-0 lg:me-[271px] lg:px-8 lg:py-12"
                                                    : "gap-5 lg:ms-[84px] lg:me-[320px] lg:max-w-[392px] lg:py-14",
                                            )}
                                        >
                                            {step === 1 ? (
                                                <>
                                                    <PillField
                                                        id="first_name"
                                                        label={t("auth.firstName")}
                                                    >
                                                        <PillInput
                                                            id="first_name"
                                                            value={form.first_name}
                                                            placeholder={t(
                                                                "auth.firstNamePlaceholder",
                                                            )}
                                                            onChange={(e) =>
                                                                patch({
                                                                    first_name: e.target.value,
                                                                })
                                                            }
                                                            autoComplete="given-name"
                                                        />
                                                    </PillField>
                                                    <PillField
                                                        id="last_name"
                                                        label={t("auth.lastName")}
                                                    >
                                                        <PillInput
                                                            id="last_name"
                                                            required
                                                            value={form.last_name}
                                                            placeholder={t(
                                                                "auth.lastNamePlaceholder",
                                                            )}
                                                            onChange={(e) =>
                                                                patch({
                                                                    last_name: e.target.value,
                                                                })
                                                            }
                                                            autoComplete="family-name"
                                                        />
                                                    </PillField>
                                                    <PillField
                                                        id="phone"
                                                        label={t("auth.phone")}
                                                    >
                                                        <PillInput
                                                            id="phone"
                                                            value={form.phone}
                                                            placeholder={t(
                                                                "auth.phonePlaceholder",
                                                            )}
                                                            inputMode="tel"
                                                            autoComplete="tel"
                                                            onChange={(e) =>
                                                                patch({ phone: e.target.value })
                                                            }
                                                        />
                                                    </PillField>
                                                    <PillField
                                                        id="email"
                                                        label={t("auth.email")}
                                                    >
                                                        <PillInput
                                                            id="email"
                                                            type="email"
                                                            value={form.email}
                                                            placeholder={t(
                                                                "auth.emailPlaceholder",
                                                            )}
                                                            autoComplete="email"
                                                            onChange={(e) =>
                                                                patch({ email: e.target.value })
                                                            }
                                                        />
                                                    </PillField>
                                                </>
                                            ) : null}

                                            {step === 2 ? (
                                                <>
                                                    <PillField
                                                        id="birth_date"
                                                        label={t("auth.birthDate")}
                                                    >
                                                        <PillInput
                                                            id="birth_date"
                                                            type={
                                                                dateFocused || form.birth_date
                                                                    ? "date"
                                                                    : "text"
                                                            }
                                                            value={form.birth_date}
                                                            placeholder={t(
                                                                "auth.birthDatePlaceholder",
                                                            )}
                                                            onFocus={(e) => {
                                                                setDateFocused(true);
                                                                const el = e.currentTarget;
                                                                requestAnimationFrame(() => {
                                                                    el.showPicker?.();
                                                                });
                                                            }}
                                                            onBlur={() => setDateFocused(false)}
                                                            onChange={(e) =>
                                                                patch({
                                                                    birth_date: e.target.value,
                                                                })
                                                            }
                                                        />
                                                    </PillField>
                                                    <PillField
                                                        id="gender"
                                                        label={t("auth.gender")}
                                                    >
                                                        <PillSelect
                                                            id="gender"
                                                            value={form.gender}
                                                            onChange={(e) =>
                                                                patch({
                                                                    gender: e.target
                                                                        .value as AuthGender | "",
                                                                })
                                                            }
                                                        >
                                                            <option value="">
                                                                {t("auth.genderPlaceholder")}
                                                            </option>
                                                            <option value="male">
                                                                {t("auth.genderMale")}
                                                            </option>
                                                            <option value="female">
                                                                {t("auth.genderFemale")}
                                                            </option>
                                                            <option value="other">
                                                                {t("auth.genderOther")}
                                                            </option>
                                                        </PillSelect>
                                                    </PillField>
                                                    <PillField
                                                        id="address_line"
                                                        label={t("auth.addressLine")}
                                                    >
                                                        <PillInput
                                                            id="address_line"
                                                            value={form.address_line}
                                                            placeholder={t(
                                                                "auth.addressPlaceholder",
                                                            )}
                                                            autoComplete="street-address"
                                                            onChange={(e) =>
                                                                patch({
                                                                    address_line: e.target.value,
                                                                })
                                                            }
                                                        />
                                                    </PillField>
                                                    <div className="mt-2 flex w-full flex-col items-end gap-4">
                                                        <RoundCheckbox
                                                            id="terms_accepted"
                                                            checked={form.terms_accepted}
                                                            onChange={(checked) =>
                                                                patch({
                                                                    terms_accepted: checked,
                                                                })
                                                            }
                                                        >
                                                            {t("auth.termsAcceptPrefix")}
                                                            <Link
                                                                href={routes.terms}
                                                                className="underline underline-offset-2"
                                                            >
                                                                {t("auth.termsAcceptLink")}
                                                            </Link>
                                                        </RoundCheckbox>
                                                        <RoundCheckbox
                                                            id="marketing_opt_in"
                                                            checked={form.marketing_opt_in}
                                                            onChange={(checked) =>
                                                                patch({
                                                                    marketing_opt_in: checked,
                                                                })
                                                            }
                                                        >
                                                            {t("auth.marketingOptIn")}
                                                        </RoundCheckbox>
                                                    </div>
                                                </>
                                            ) : null}

                                            {step === 3 ? (
                                                <div className="flex w-full max-w-[460px] flex-col items-center text-center">
                                                    <img
                                                        src={AUTH_IMAGES.otpPhoneIcon}
                                                        alt=""
                                                        className="h-[81px] w-[101px] object-contain"
                                                    />
                                                    <h2 className="mt-5 text-[26px] font-extrabold text-sabo-dark">
                                                        {otpUsesPhone
                                                            ? t("auth.otpPhoneTitle")
                                                            : t("auth.otpTitle")}
                                                    </h2>
                                                    <p className="mt-2 text-lg font-light leading-[1.2] text-sabo-dark/80">
                                                        {otpUsesPhone
                                                            ? t("auth.otpPhoneLine1")
                                                            : t("auth.otpEmailLine1")}
                                                        <br />
                                                        {otpUsesPhone
                                                            ? t("auth.otpPhoneLine2")
                                                            : t("auth.otpEmailLine2")}
                                                    </p>
                                                    <div className="mt-6 w-full">
                                                        <OtpInput
                                                            value={otp}
                                                            onChange={(code) => {
                                                                setOtp(code);
                                                                setError(null);
                                                            }}
                                                            label={t("auth.otpLabel")}
                                                            disabled={pending}
                                                            size="register"
                                                        />
                                                    </div>
                                                    <p className="mt-6 text-base text-sabo-dark/80">
                                                        <span className="font-light">
                                                            {t("auth.otpDidNotReceive")}{" "}
                                                        </span>
                                                        <button
                                                            type="button"
                                                            className="underline underline-offset-2 disabled:opacity-50"
                                                            disabled={pending || cooldown > 0}
                                                            onClick={resend}
                                                        >
                                                            {cooldown > 0
                                                                ? t("auth.resendCodeIn", {
                                                                      seconds: cooldown,
                                                                  })
                                                                : t("auth.resendCode")}
                                                        </button>
                                                    </p>
                                                </div>
                                            ) : null}

                                            {error ? (
                                                <p
                                                    className="w-full text-center text-sm text-sabo-red"
                                                    role="alert"
                                                >
                                                    {error}
                                                </p>
                                            ) : null}
                                        </div>

                                        {/* Desktop logo + stepper over panel */}
                                        <div className="pointer-events-none absolute inset-y-0 end-0 hidden w-[333px] lg:block">
                                            <div className="pointer-events-none absolute end-[95px] top-6">
                                                <AuthLogo />
                                            </div>
                                            <div className="pointer-events-auto absolute end-0 top-[210px]">
                                                <RegisterStepper step={step as 1 | 2 | 3} />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <NextButton
                                    onClick={
                                        step === 1
                                            ? goStep1
                                            : step === 2
                                              ? goStep2
                                              : verifyOtp
                                    }
                                    disabled={
                                        pending ||
                                        (step === 3 && otp.length !== OTP_LENGTH)
                                    }
                                    className="absolute -bottom-8 start-0 z-20 lg:-start-12 lg:-bottom-10"
                                />
                            </div>
                        </>
                    ) : (
                        <div className="relative w-full max-w-[1027px]">
                            <div className="relative overflow-hidden rounded-[39px] bg-sabo-dark px-5 py-10 text-white shadow-[0_0_109px_rgba(0,0,0,0.15)] lg:min-h-[731px] lg:px-10 lg:py-12">
                                <div className="absolute end-8 top-8 hidden lg:block">
                                    <div className="relative size-[174px]">
                                        <img
                                            src={AUTH_IMAGES.successCircle}
                                            alt=""
                                            className="absolute inset-0 size-full"
                                        />
                                        <img
                                            src={AUTH_IMAGES.logoSymbol}
                                            alt=""
                                            className="absolute left-1/2 top-[41px] h-16 w-[95px] -translate-x-1/2 object-contain object-top"
                                        />
                                        <img
                                            src={AUTH_IMAGES.successLogoText}
                                            alt="SABO"
                                            className="absolute left-1/2 top-[143px] h-[30px] w-[81px] -translate-x-1/2"
                                        />
                                    </div>
                                </div>

                                <div className="mb-8 flex justify-center lg:hidden">
                                    <div className="relative size-28">
                                        <img
                                            src={AUTH_IMAGES.successCircle}
                                            alt=""
                                            className="absolute inset-0 size-full"
                                        />
                                        <img
                                            src={AUTH_IMAGES.logoSymbol}
                                            alt=""
                                            className="absolute left-1/2 top-8 h-12 w-16 -translate-x-1/2 object-contain"
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-8 lg:grid-cols-[476px_1fr] lg:items-start">
                                    <div className="flex flex-col gap-[25px]">
                                        {ROLES.map((item) => (
                                            <button
                                                key={item.role}
                                                type="button"
                                                aria-pressed={role === item.role}
                                                disabled={pending}
                                                onClick={() => submitRole(item.role)}
                                                className={cn(
                                                    "relative flex min-h-[210px] w-full items-center gap-3 rounded-[25px] bg-white px-4 py-5 text-sabo-black shadow-[0_0_4.5px_rgba(92,123,185,0.25)] disabled:opacity-60",
                                                    role === item.role &&
                                                        "border-[5px] border-sabo-yellow",
                                                )}
                                            >
                                                <div className="flex flex-1 flex-col items-end gap-2 text-right">
                                                    <span className="text-[25px] font-bold leading-tight text-sabo-black/80">
                                                        {item.title}
                                                    </span>
                                                    <span className="max-w-[223px] text-base font-light text-sabo-black/80">
                                                        {t(item.bodyKey)}
                                                    </span>
                                                </div>
                                                <RoleSprite role={item.role} />
                                            </button>
                                        ))}
                                    </div>

                                    <div className="flex flex-col items-center text-center lg:items-end lg:pt-[420px] lg:text-right">
                                        <h1 className="whitespace-pre-line text-5xl font-extrabold leading-none lg:text-[80px]">
                                            {t("auth.stepSuccess").replace(" ", "\n")}
                                        </h1>
                                        <p className="mt-6 text-3xl font-normal lg:text-[54px]">
                                            {t("auth.stepSuccessAsk")}
                                        </p>
                                    </div>
                                </div>

                                {error ? (
                                    <p
                                        className="mt-6 text-center text-sm text-sabo-yellow"
                                        role="alert"
                                    >
                                        {error}
                                    </p>
                                ) : null}
                            </div>
                        </div>
                    )}

                    <div className="mt-16 w-full">
                        <MarketingFooterCredit tone="onLight" />
                    </div>
                </div>
            </section>
        </MarketingPageShell>
    );
}
