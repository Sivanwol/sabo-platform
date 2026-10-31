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
  const onNext = step === 1 ? goStep1 : step === 2 ? goStep2 : verifyOtp;
  const nextPos =
    step === 1
      ? "lg:left-[-53px] lg:top-[463px]"
      : step === 2
        ? "lg:left-[-53px] lg:top-[458px]"
        : "lg:left-[-41px] lg:top-[415px]";

  return (
    <MarketingPageShell title={title} cookiesHref={routes.cookies}>
      <section className="relative flex min-h-svh flex-col overflow-hidden">
        <AuthRegisterBackground variant={step === 4 ? "success" : "default"} />

        <div className="relative z-10 mx-auto flex w-full flex-1 flex-col items-center px-4 pb-6 pt-10 lg:pt-[100px]">
          {step < 4 ? (
            <>
              <h1 className="font-marketing text-5xl font-extrabold text-sabo-dark lg:text-[80px]">
                {t("auth.pageTitle")}
              </h1>

              <div
                className={cn(
                  "relative mt-8 w-full max-w-[885px] rounded-[39px] bg-white shadow-[0_0_109px_rgba(0,0,0,0.15)] lg:mt-10 lg:w-[885px]",
                  step === 3 ? "lg:h-[490px]" : "lg:h-[532px]",
                )}
              >
                {/* Dark panel + logo + stepper (desktop, physical coordinates) */}
                <img
                  src={panelSrc}
                  alt=""
                  aria-hidden
                  className="pointer-events-none absolute left-[614px] top-[-56px] hidden h-auto w-[271px] lg:block"
                />
                <AuthLogo
                  size="sm"
                  className="absolute left-[709px] top-[-32px] hidden lg:block"
                />
                <RegisterStepper
                  step={step as 1 | 2 | 3}
                  className={cn(
                    "absolute left-[552px] hidden lg:block",
                    step === 3 ? "top-[106px]" : "top-[151px]",
                  )}
                />

                {/* Mobile band */}
                <div className="m-4 flex flex-col items-center gap-4 rounded-[28px] bg-sabo-dark px-4 py-6 lg:hidden">
                  <AuthLogo size="sm" />
                  <RegisterStepper
                    step={step as 1 | 2 | 3}
                    className="relative w-full max-w-[333px]"
                  />
                </div>

                {step === 1 ? (
                  <div className="flex flex-col gap-5 px-6 pb-10 lg:absolute lg:left-[84px] lg:top-[53px] lg:w-[392px] lg:p-0">
                    <PillField id="first_name" label={t("auth.firstName")}>
                      <PillInput
                        id="first_name"
                        value={form.first_name}
                        placeholder={t("auth.firstNamePlaceholder")}
                        onChange={(e) => patch({ first_name: e.target.value })}
                        autoComplete="given-name"
                      />
                    </PillField>
                    <PillField id="last_name" label={t("auth.lastName")}>
                      <PillInput
                        id="last_name"
                        required
                        value={form.last_name}
                        placeholder={t("auth.lastNamePlaceholder")}
                        onChange={(e) => patch({ last_name: e.target.value })}
                        autoComplete="family-name"
                      />
                    </PillField>
                    <PillField id="phone" label={t("auth.phone")}>
                      <PillInput
                        id="phone"
                        value={form.phone}
                        placeholder={t("auth.phonePlaceholder")}
                        inputMode="tel"
                        autoComplete="tel"
                        onChange={(e) => patch({ phone: e.target.value })}
                      />
                    </PillField>
                    <PillField id="email" label={t("auth.email")}>
                      <PillInput
                        id="email"
                        type="email"
                        value={form.email}
                        placeholder={t("auth.emailPlaceholder")}
                        autoComplete="email"
                        onChange={(e) => patch({ email: e.target.value })}
                      />
                    </PillField>
                  </div>
                ) : null}

                {step === 2 ? (
                  <div className="flex flex-col gap-5 px-6 pb-10 lg:contents">
                    <div className="flex flex-col gap-5 lg:absolute lg:left-[80px] lg:top-[56px] lg:w-[392px]">
                      <PillField id="birth_date" label={t("auth.birthDate")}>
                        <PillInput
                          id="birth_date"
                          type={
                            dateFocused || form.birth_date ? "date" : "text"
                          }
                          value={form.birth_date}
                          placeholder={t("auth.birthDatePlaceholder")}
                          onFocus={(e) => {
                            setDateFocused(true);
                            const el = e.currentTarget;
                            requestAnimationFrame(() => {
                              el.showPicker?.();
                            });
                          }}
                          onBlur={() => setDateFocused(false)}
                          onChange={(e) =>
                            patch({ birth_date: e.target.value })
                          }
                        />
                      </PillField>
                      <PillField id="gender" label={t("auth.gender")}>
                        <PillSelect
                          id="gender"
                          value={form.gender}
                          onChange={(e) =>
                            patch({ gender: e.target.value as AuthGender | "" })
                          }
                        >
                          <option value="">
                            {t("auth.genderPlaceholder")}
                          </option>
                          <option value="male">{t("auth.genderMale")}</option>
                          <option value="female">
                            {t("auth.genderFemale")}
                          </option>
                          <option value="other">{t("auth.genderOther")}</option>
                        </PillSelect>
                      </PillField>
                      <PillField
                        id="address_line"
                        label={t("auth.addressLine")}
                      >
                        <PillInput
                          id="address_line"
                          value={form.address_line}
                          placeholder={t("auth.addressPlaceholder")}
                          autoComplete="street-address"
                          onChange={(e) =>
                            patch({ address_line: e.target.value })
                          }
                        />
                      </PillField>
                    </div>
                    <div className="flex flex-col gap-[18px] lg:absolute lg:left-[80px] lg:top-[411px] lg:w-[392px]">
                      <RoundCheckbox
                        id="terms_accepted"
                        checked={form.terms_accepted}
                        onChange={(checked) =>
                          patch({ terms_accepted: checked })
                        }
                      >
                        <span>
                          {t("auth.termsAcceptPrefix")}
                          <Link
                            href={routes.terms}
                            className="underline underline-offset-2"
                          >
                            {t("auth.termsAcceptLink")}
                          </Link>
                        </span>
                      </RoundCheckbox>
                      <RoundCheckbox
                        id="marketing_opt_in"
                        checked={form.marketing_opt_in}
                        onChange={(checked) =>
                          patch({ marketing_opt_in: checked })
                        }
                      >
                        {t("auth.marketingOptIn")}
                      </RoundCheckbox>
                    </div>
                  </div>
                ) : null}

                {step === 3 ? (
                  <div className="flex flex-col items-center px-4 pb-16 text-center lg:absolute lg:left-0 lg:top-0 lg:w-[589px] lg:p-0 lg:pt-[50px]">
                    <img
                      src={AUTH_IMAGES.otpPhoneIcon}
                      alt=""
                      className="h-[81px] w-[101px] object-contain"
                    />
                    <h2 className="mt-[18px] text-[26px] font-extrabold leading-8 text-sabo-dark">
                      {otpUsesPhone
                        ? t("auth.otpPhoneTitle")
                        : t("auth.otpTitle")}
                    </h2>
                    <p className="mt-1 text-lg font-light leading-[1.2] text-sabo-dark/80">
                      {otpUsesPhone
                        ? t("auth.otpPhoneLine1")
                        : t("auth.otpEmailLine1")}
                      <br />
                      {otpUsesPhone
                        ? t("auth.otpPhoneLine2")
                        : t("auth.otpEmailLine2")}
                    </p>
                    <div className="mt-[22px] w-full">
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
                    <p className="mt-[22px] text-base text-sabo-dark/80">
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
                          ? t("auth.resendCodeIn", { seconds: cooldown })
                          : t("auth.resendCode")}
                      </button>
                    </p>
                  </div>
                ) : null}

                {error ? (
                  <p
                    className="px-6 pb-4 text-center text-sm text-sabo-red lg:absolute lg:bottom-2 lg:left-0 lg:w-[589px] lg:p-0"
                    role="alert"
                  >
                    {error}
                  </p>
                ) : null}

                <NextButton
                  onClick={onNext}
                  disabled={
                    pending || (step === 3 && otp.length !== OTP_LENGTH)
                  }
                  className={cn(
                    "z-20 mx-auto mb-[-30px] block lg:absolute lg:m-0",
                    nextPos,
                  )}
                />
              </div>
            </>
          ) : (
            <div className="relative mt-4 w-full max-w-[1027px] rounded-[39px] bg-sabo-dark px-5 py-10 text-white shadow-[0_0_109px_rgba(0,0,0,0.15)] lg:mt-10 lg:h-[731px] lg:w-[1027px] lg:max-w-none lg:p-0">
              <div className="absolute left-[797px] top-[41px] hidden size-[174px] lg:block">
                <img
                  src={AUTH_IMAGES.successCircle}
                  alt=""
                  className="absolute inset-0 size-full"
                />
              </div>
              <AuthLogo
                size="md"
                textSrc={AUTH_IMAGES.successLogoText}
                className="absolute left-[818px] top-[82px] hidden lg:block"
              />

              <div className="mb-8 flex justify-center lg:hidden">
                <div className="flex size-28 items-center justify-center rounded-full bg-white">
                  <AuthLogo size="sm" />
                </div>
              </div>

              <div className="flex flex-col gap-[25px] lg:absolute lg:left-[25px] lg:top-[28px] lg:w-[476px]">
                {ROLES.map((item) => (
                  <button
                    key={item.role}
                    type="button"
                    aria-pressed={role === item.role}
                    disabled={pending}
                    onClick={() => submitRole(item.role)}
                    className={cn(
                      "flex min-h-[210px] w-full items-center gap-3 rounded-[25px] border-[5px] bg-white px-[21px] py-5 text-sabo-black shadow-[0_0_4.5px_rgba(92,123,185,0.25)] disabled:opacity-60",
                      role === item.role
                        ? "border-sabo-yellow"
                        : "border-transparent",
                    )}
                  >
                    <RoleSprite role={item.role} />
                    <span className="flex flex-1 flex-col items-start gap-2 text-right">
                      <span className="text-[25px] font-bold leading-tight text-sabo-black/80">
                        {item.title}
                      </span>
                      <span className="max-w-[223px] text-base font-light text-sabo-black/80">
                        {t(item.bodyKey)}
                      </span>
                    </span>
                  </button>
                ))}
              </div>

              <p className="mt-8 whitespace-pre-line text-center text-5xl font-extrabold leading-none lg:absolute lg:right-[66px] lg:top-[464px] lg:mt-0 lg:text-right lg:text-[80px]">
                {t("auth.stepSuccess").replace(" ", "\n")}
              </p>
              <p className="mt-6 text-center text-3xl font-normal lg:absolute lg:left-[772.5px] lg:top-[637px] lg:mt-0 lg:-translate-x-1/2 lg:whitespace-nowrap lg:text-[54px]">
                {t("auth.stepSuccessAsk")}
              </p>

              {error ? (
                <p
                  className="mt-6 text-center text-sm text-sabo-yellow lg:absolute lg:bottom-3 lg:left-[25px] lg:mt-0 lg:w-[476px]"
                  role="alert"
                >
                  {error}
                </p>
              ) : null}
            </div>
          )}

          <div className="mt-auto w-full pt-16">
            <MarketingFooterCredit tone="onLight" />
          </div>
        </div>
      </section>
    </MarketingPageShell>
  );
}
