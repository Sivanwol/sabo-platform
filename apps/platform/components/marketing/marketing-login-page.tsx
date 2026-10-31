"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useState, useTransition } from "react";
import { OtpInput, OTP_LENGTH } from "@/components/auth/otp-input";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { sendLoginCode, verifyLoginCode } from "@/lib/auth-api";
import { t } from "@/lib/i18n/he";
import type { MarketingHomePayload, MarketingHomeRoutes } from "@/types/marketing";

type MarketingLoginPageProps = {
    contact: MarketingHomePayload["contact"];
    routes: MarketingHomeRoutes;
    title: string;
};

/** Passwordless OTP login — identifier then 5-digit code (Figma 725:4317 / 725:4356). */
export function MarketingLoginPage({
    contact,
    routes,
    title,
}: MarketingLoginPageProps) {
    const router = useRouter();
    const [step, setStep] = useState<"identifier" | "otp">("identifier");
    const [identifier, setIdentifier] = useState("");
    const [otp, setOtp] = useState("");
    const [cooldown, setCooldown] = useState(0);
    const [error, setError] = useState<string | null>(null);
    const [pending, startTransition] = useTransition();

    useEffect(() => {
        if (cooldown <= 0) {
            return;
        }
        const id = window.setTimeout(() => setCooldown((c) => c - 1), 1000);
        return () => window.clearTimeout(id);
    }, [cooldown]);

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
            <div className="relative overflow-hidden">
                <img
                    src="/images/marketing/auth/auth-hero.svg"
                    alt=""
                    className="pointer-events-none absolute inset-y-0 left-0 hidden h-full w-1/3 object-cover opacity-80 lg:block"
                />
                <MarketingHeader routes={routes} />
                <main
                    className="relative z-10 mx-auto flex min-h-[60vh] w-full max-w-md flex-col px-4 pb-16 pt-28 sm:pt-32"
                    aria-label={t("marketing.header.login")}
                >
                    <h1 className="font-marketing text-3xl font-extrabold text-sabo-dark sm:text-4xl">
                        {step === "otp" ? t("auth.otpTitle") : t("auth.loginTitle")}
                    </h1>
                    <p className="mt-2 text-sm text-sabo-gray">
                        {step === "otp" ? t("auth.otpDescription") : t("auth.loginDescription")}
                    </p>

                    <div className="mt-8 space-y-5 rounded-[28px] bg-white p-5 shadow-sabo-card sm:p-8">
                        {step === "identifier" ? (
                            <>
                                <div className="space-y-2">
                                    <Label htmlFor="login-identifier">
                                        {t("auth.loginIdentifier")}
                                    </Label>
                                    <Input
                                        id="login-identifier"
                                        value={identifier}
                                        onChange={(e) => {
                                            setIdentifier(e.target.value);
                                            setError(null);
                                        }}
                                        placeholder={t("auth.loginIdentifierPlaceholder")}
                                        autoComplete="username"
                                        className="h-11 rounded-xl"
                                        onKeyDown={(e) => {
                                            if (e.key === "Enter") {
                                                e.preventDefault();
                                                sendCode();
                                            }
                                        }}
                                    />
                                </div>
                                <Button
                                    type="button"
                                    className="h-12 w-full rounded-full bg-sabo-yellow text-base font-semibold text-sabo-black hover:bg-sabo-black hover:text-white"
                                    disabled={pending}
                                    onClick={sendCode}
                                >
                                    {t("auth.sendCode")}
                                </Button>
                            </>
                        ) : (
                            <>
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
                                    onClick={verify}
                                >
                                    {t("auth.verifyAndLogin")}
                                </Button>
                                <button
                                    type="button"
                                    className="w-full text-sm text-sabo-gray underline-offset-2 hover:underline disabled:opacity-50"
                                    disabled={pending || cooldown > 0}
                                    onClick={sendCode}
                                >
                                    {cooldown > 0
                                        ? t("auth.resendCodeIn", { seconds: cooldown })
                                        : t("auth.resendCode")}
                                </button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="w-full"
                                    disabled={pending}
                                    onClick={() => {
                                        setStep("identifier");
                                        setOtp("");
                                    }}
                                >
                                    {t("auth.returnToLogin")} {t("auth.loginIdentifier")}
                                </Button>
                            </>
                        )}

                        {error ? (
                            <p className="text-center text-sm text-sabo-red" role="alert">
                                {error}
                            </p>
                        ) : null}

                        <p className="text-center text-sm text-sabo-gray">
                            {t("auth.noAccount")}{" "}
                            <Link
                                href={routes.registerBusiness}
                                className="font-medium text-sabo-black underline-offset-2 hover:underline"
                            >
                                {t("auth.register")}
                            </Link>
                        </p>
                    </div>
                </main>
                <MarketingFooter contact={contact} routes={routes} />
            </div>
        </MarketingPageShell>
    );
}
