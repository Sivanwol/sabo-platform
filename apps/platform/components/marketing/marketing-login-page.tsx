"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useMemo, useState, useTransition } from "react";
import {
    AUTH_IMAGES,
    AuthLogo,
    PillField,
    PillInput,
} from "@/components/auth/auth-ui";
import { OtpInput, OTP_LENGTH } from "@/components/auth/otp-input";
import { MarketingFooterCredit } from "@/components/marketing/marketing-footer";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { sendLoginCode, verifyLoginCode } from "@/lib/auth-api";
import { fetchContentFooterClient } from "@/lib/content/footer-client";
import { t } from "@/lib/i18n/he";
import { toWhatsAppUrl } from "@/lib/marketing/whatsapp-url";
import type { MarketingHomeRoutes } from "@/types/marketing";
import { cn } from "@/lib/utils";

type MarketingLoginPageProps = {
    routes: MarketingHomeRoutes;
    title: string;
};

type Channel = "phone" | "email";

/** Passwordless OTP login — identifier then 5-digit code (Figma 725:4317 / 725:4356). */
export function MarketingLoginPage({ routes, title }: MarketingLoginPageProps) {
    const router = useRouter();
    const [step, setStep] = useState<"identifier" | "otp">("identifier");
    const [channel, setChannel] = useState<Channel>("phone");
    const [identifier, setIdentifier] = useState("");
    const [otp, setOtp] = useState("");
    const [cooldown, setCooldown] = useState(0);
    const [error, setError] = useState<string | null>(null);
    const [pending, startTransition] = useTransition();
    const [supportHref, setSupportHref] = useState<string | null>(null);

    useEffect(() => {
        if (cooldown <= 0) {
            return;
        }
        const id = window.setTimeout(() => setCooldown((c) => c - 1), 1000);
        return () => window.clearTimeout(id);
    }, [cooldown]);

    useEffect(() => {
        void fetchContentFooterClient().then((footer) => {
            const contact = footer.contact;
            const whatsapp = toWhatsAppUrl(contact.whatsapp ?? contact.phone);
            if (whatsapp) {
                setSupportHref(whatsapp);
                return;
            }
            if (contact.email) {
                setSupportHref(`mailto:${contact.email}`);
                return;
            }
            if (contact.phone) {
                setSupportHref(`tel:${contact.phone.replace(/[^\d+]/g, "")}`);
                return;
            }
            setSupportHref(null);
        });
    }, []);

    const fieldLabel = useMemo(
        () => (channel === "phone" ? t("auth.phone") : t("auth.email")),
        [channel],
    );
    const fieldPlaceholder = useMemo(
        () =>
            channel === "phone"
                ? t("auth.loginPhonePlaceholder")
                : t("auth.loginEmailPlaceholder"),
        [channel],
    );

    function switchChannel(next: Channel) {
        setChannel(next);
        setStep("identifier");
        setOtp("");
        setError(null);
        setIdentifier("");
    }

    function sendCode() {
        const value = identifier.trim();
        if (!value) {
            setError(t("auth.required"));
            return;
        }
        startTransition(async () => {
            try {
                const result = await sendLoginCode(value);
                setCooldown(result.cooldown_seconds || 30);
                setStep("otp");
                setError(null);
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    function verify() {
        if (otp.length !== OTP_LENGTH) {
            setError(t("auth.required"));
            return;
        }
        startTransition(async () => {
            try {
                await verifyLoginCode({ identifier: identifier.trim(), code: otp });
                router.push("/dashboard");
            } catch {
                setError(t("auth.errorGeneric"));
            }
        });
    }

    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            <section
                className="relative min-h-[calc(100svh-1px)] overflow-hidden bg-white"
                aria-label={t("marketing.header.login")}
            >
                <div className="flex min-h-[calc(100svh-1px)] flex-col lg:flex-row">
                    {/* Photo / hero band */}
                    <div className="relative min-h-[280px] flex-1 overflow-hidden lg:min-h-svh lg:max-w-[68%]">
                        <img
                            src={AUTH_IMAGES.loginPhoto}
                            alt=""
                            className="absolute inset-0 size-full object-cover object-[20%_center]"
                        />
                        <div className="absolute inset-x-0 top-0 h-[520px] max-h-full bg-gradient-to-b from-[rgba(15,31,20,0.85)] to-transparent" />
                        <div className="relative z-10 flex h-full flex-col items-center justify-center gap-2.5 px-6 py-16 text-center text-white">
                            <h1 className="font-marketing text-4xl font-extrabold lg:text-[80px]">
                                {t("auth.loginHeroTitle")}
                            </h1>
                            <p className="max-w-[560px] text-lg font-light leading-[1.2] text-white/80">
                                {t("auth.loginHeroSubtitle")}
                            </p>
                            <div className="h-6" aria-hidden />
                            <Link
                                href={routes.registerBusiness}
                                className="inline-flex h-14 w-[200px] items-center justify-center rounded-full bg-sabo-red text-[25px] font-bold text-white"
                            >
                                {t("auth.loginRegisterCta")}
                            </Link>
                        </div>
                    </div>

                    {/* Form panel */}
                    <div className="relative z-10 -mt-8 flex w-full flex-col items-center rounded-t-[44px] bg-white px-6 pb-10 pt-12 shadow-[-6px_0_40px_rgba(0,0,0,0.18)] lg:mt-0 lg:w-[573px] lg:max-w-[38%] lg:shrink-0 lg:rounded-none lg:rounded-s-[44px] lg:px-12 lg:pt-20 lg:shadow-[-6px_0_40px_rgba(0,0,0,0.18)]">
                        <div className="flex w-full max-w-[380px] flex-col items-center gap-2.5">
                            <AuthLogo
                                textSrc={AUTH_IMAGES.loginLogoText}
                                symbolClassName="h-[82px] w-[123px]"
                                textClassName="mt-0 h-[38px] w-[105px]"
                            />
                            <div className="h-3.5" aria-hidden />
                            <h2 className="text-5xl font-extrabold text-sabo-dark lg:text-[80px]">
                                {t("auth.loginTitle")}
                            </h2>

                            {step === "identifier" ? (
                                <p className="text-center text-lg font-light leading-[1.2] text-[#7c7878]">
                                    {t("auth.loginDescription")}
                                </p>
                            ) : (
                                <p className="text-center text-lg font-light leading-[1.2] text-sabo-dark/80">
                                    {channel === "phone"
                                        ? t("auth.otpPhoneLine1")
                                        : t("auth.otpEmailLine1")}
                                    <br />
                                    {channel === "phone"
                                        ? t("auth.otpPhoneLine2")
                                        : t("auth.otpEmailLine2")}
                                </p>
                            )}

                            <div className="h-6" aria-hidden />

                            {step === "identifier" ? (
                                <>
                                    <div
                                        role="tablist"
                                        aria-label={t("auth.loginTitle")}
                                        className="flex w-full gap-1 rounded-full bg-[#f3f4f5] p-[5px]"
                                    >
                                        {(
                                            [
                                                ["phone", t("auth.loginTabPhone")],
                                                ["email", t("auth.loginTabEmail")],
                                            ] as const
                                        ).map(([value, label]) => {
                                            const selected = channel === value;
                                            return (
                                                <button
                                                    key={value}
                                                    type="button"
                                                    role="tab"
                                                    aria-selected={selected}
                                                    onClick={() => switchChannel(value)}
                                                    className={cn(
                                                        "flex-1 rounded-full pb-2.5 pt-3 text-xl font-medium text-sabo-dark/80",
                                                        selected && "bg-sabo-yellow",
                                                    )}
                                                >
                                                    {label}
                                                </button>
                                            );
                                        })}
                                    </div>

                                    <div className="h-3.5" aria-hidden />

                                    <div className="flex w-full flex-col gap-[22px]">
                                        <PillField id="login-identifier" label={fieldLabel}>
                                            <PillInput
                                                id="login-identifier"
                                                value={identifier}
                                                placeholder={fieldPlaceholder}
                                                type={channel === "email" ? "email" : "tel"}
                                                inputMode={
                                                    channel === "email" ? "email" : "tel"
                                                }
                                                autoComplete={
                                                    channel === "email" ? "email" : "tel"
                                                }
                                                onChange={(e) => {
                                                    setIdentifier(e.target.value);
                                                    setError(null);
                                                }}
                                                onKeyDown={(e) => {
                                                    if (e.key === "Enter") {
                                                        e.preventDefault();
                                                        sendCode();
                                                    }
                                                }}
                                            />
                                        </PillField>

                                        <button
                                            type="button"
                                            disabled={pending}
                                            onClick={sendCode}
                                            className="flex h-[62px] w-full items-center justify-center rounded-full bg-sabo-yellow px-6 text-[25px] font-bold text-sabo-dark disabled:opacity-60"
                                        >
                                            {t("auth.sendCode")}
                                        </button>

                                        {supportHref ? (
                                            <p className="flex flex-wrap items-center justify-center gap-1.5 text-center text-base text-sabo-dark">
                                                <span className="opacity-80">
                                                    {t("auth.loginHelp")}
                                                </span>
                                                <a
                                                    href={supportHref}
                                                    className="underline underline-offset-2 opacity-80"
                                                    target={
                                                        supportHref.startsWith("http")
                                                            ? "_blank"
                                                            : undefined
                                                    }
                                                    rel={
                                                        supportHref.startsWith("http")
                                                            ? "noreferrer"
                                                            : undefined
                                                    }
                                                >
                                                    {t("auth.loginSupport")}
                                                </a>
                                            </p>
                                        ) : null}
                                    </div>
                                </>
                            ) : (
                                <div className="flex w-full flex-col items-center gap-6">
                                    <OtpInput
                                        value={otp}
                                        onChange={(code) => {
                                            setOtp(code);
                                            setError(null);
                                        }}
                                        label={t("auth.otpLabel")}
                                        disabled={pending}
                                        size="login"
                                    />
                                    <button
                                        type="button"
                                        disabled={pending || otp.length !== OTP_LENGTH}
                                        onClick={verify}
                                        className="flex h-[62px] w-full items-center justify-center rounded-full bg-sabo-yellow px-6 text-[25px] font-bold text-sabo-dark disabled:opacity-60"
                                    >
                                        {t("auth.verifyAndLogin")}
                                    </button>
                                    <p className="text-base text-sabo-dark/80">
                                        <span className="font-light">
                                            {t("auth.otpDidNotReceive")}{" "}
                                        </span>
                                        <button
                                            type="button"
                                            className="underline underline-offset-2 disabled:opacity-50"
                                            disabled={pending || cooldown > 0}
                                            onClick={sendCode}
                                        >
                                            {cooldown > 0
                                                ? t("auth.resendCodeIn", {
                                                      seconds: cooldown,
                                                  })
                                                : t("auth.resendCode")}
                                        </button>
                                    </p>
                                    {supportHref ? (
                                        <p className="flex flex-wrap items-center justify-center gap-1.5 text-center text-base text-sabo-dark">
                                            <span className="opacity-80">
                                                {t("auth.loginHelp")}
                                            </span>
                                            <a
                                                href={supportHref}
                                                className="underline underline-offset-2 opacity-80"
                                                target={
                                                    supportHref.startsWith("http")
                                                        ? "_blank"
                                                        : undefined
                                                }
                                                rel={
                                                    supportHref.startsWith("http")
                                                        ? "noreferrer"
                                                        : undefined
                                                }
                                            >
                                                {t("auth.loginSupport")}
                                            </a>
                                        </p>
                                    ) : null}
                                </div>
                            )}

                            {error ? (
                                <p
                                    className="w-full text-center text-sm text-sabo-red"
                                    role="alert"
                                >
                                    {error}
                                </p>
                            ) : null}
                        </div>

                        <div className="mt-auto w-full pt-10">
                            <MarketingFooterCredit tone="onLight" />
                        </div>
                    </div>
                </div>
            </section>
        </MarketingPageShell>
    );
}
