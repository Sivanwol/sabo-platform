"use client";

import type {
  InputHTMLAttributes,
  ReactNode,
  SelectHTMLAttributes,
} from "react";
import { t } from "@/lib/i18n/he";
import { cn } from "@/lib/utils";

export const AUTH_IMAGES = {
  bgBoxes: "/images/marketing/auth/bg-boxes.png",
  bgRoad: "/images/marketing/auth/bg-road.png",
  buttonNext: "/images/marketing/auth/button-next.svg",
  checkboxCheck: "/images/marketing/auth/checkbox-check.svg",
  loginLogoText: "/images/marketing/auth/login-logo-text.svg",
  loginPhoto: "/images/marketing/auth/login-photo.png",
  logoSymbol: "/images/marketing/auth/logo-symbol.png",
  logoText: "/images/marketing/auth/logo-text.svg",
  otpPhoneIcon: "/images/marketing/auth/otp-phone-icon.png",
  panelShort: "/images/marketing/auth/panel-short.svg",
  panelTall: "/images/marketing/auth/panel-tall.svg",
  rolesSprite: "/images/marketing/auth/roles-sprite.png",
  stepperDivider: "/images/marketing/auth/stepper-divider.svg",
  successCircle: "/images/marketing/auth/success-circle.svg",
  successLogoText: "/images/marketing/auth/success-logo-text.svg",
} as const;

/**
 * Both Figma photo layers, framed as in the 1512x998 frame (percentages of the section height)
 * so the boxes and road fill the screen down to the bottom edge.
 */
export function AuthRegisterBackground({
  variant = "default",
}: {
  variant?: "default" | "success";
}) {
  const boxes =
    variant === "success"
      ? "left-[-6.68%] top-[-35.57%] h-[145.7%] w-[106.68%]"
      : "left-0 top-[-25.75%] h-[136.6%] w-full";

  return (
    <div
      aria-hidden
      className="pointer-events-none absolute inset-0 overflow-hidden"
    >
      <img
        src={AUTH_IMAGES.bgBoxes}
        alt=""
        className={cn("absolute max-w-none object-cover", boxes)}
      />
      <img
        src={AUTH_IMAGES.bgRoad}
        alt=""
        className="absolute left-[-0.53%] top-[-27.96%] h-[137.4%] w-[100.53%] max-w-none object-cover"
      />
    </div>
  );
}

const LOGO_SIZES = {
  /** Registration panel (65x43 symbol). */
  sm: {
    box: "h-[63px] w-[74px]",
    symbol: "h-[43px] w-[65px]",
    text: "left-[19px] top-[43px] h-5 w-[55px]",
  },
  /** Step 4 success circle (95x64 symbol). */
  md: {
    box: "h-[93px] w-[109px]",
    symbol: "h-16 w-[95px]",
    text: "left-7 top-[63px] h-[30px] w-[81px]",
  },
  /** Login panel (123x82 symbol). */
  lg: {
    box: "h-[120px] w-[141px]",
    symbol: "h-[82px] w-[123px]",
    text: "left-9 top-[82px] h-[38px] w-[105px]",
  },
} as const;

/** Figma logo: the PNG is cropped to the S mark, the wordmark is a separate SVG. */
export function AuthLogo({
  size = "sm",
  textSrc = AUTH_IMAGES.logoText,
  className,
}: {
  size?: keyof typeof LOGO_SIZES;
  textSrc?: string;
  className?: string;
}) {
  const s = LOGO_SIZES[size];

  return (
    <div className={cn("shrink-0", s.box, className ?? "relative")}>
      <div className={cn("absolute left-0 top-0 overflow-hidden", s.symbol)}>
        <img
          src={AUTH_IMAGES.logoSymbol}
          alt=""
          className="absolute left-[1.03%] top-[-0.13%] h-[154.63%] w-[98.97%] max-w-none"
        />
      </div>
      <img src={textSrc} alt="SABO" className={cn("absolute", s.text)} />
    </div>
  );
}

type PillFieldProps = {
  id: string;
  label: string;
  children: ReactNode;
  className?: string;
};

/** Label + 62px pill control. Under RTL `items-start` puts the label on the right, as in Figma. */
export function PillField({ id, label, children, className }: PillFieldProps) {
  return (
    <div className={cn("flex w-full flex-col items-start gap-2", className)}>
      <label htmlFor={id} className="text-xl font-medium text-sabo-dark/80">
        {label}
      </label>
      {children}
    </div>
  );
}

const pillControlClass =
  "h-[62px] w-full rounded-full bg-white px-8 text-right text-lg font-light text-sabo-dark shadow-[0_0_4.5px_rgba(92,123,185,0.25)] outline-none placeholder:text-sabo-dark/80 focus-visible:ring-2 focus-visible:ring-sabo-yellow";

export function PillInput({
  className,
  ...props
}: InputHTMLAttributes<HTMLInputElement>) {
  return <input className={cn(pillControlClass, className)} {...props} />;
}

export function PillSelect({
  className,
  children,
  ...props
}: SelectHTMLAttributes<HTMLSelectElement>) {
  return (
    <select
      className={cn(pillControlClass, "appearance-none", className)}
      {...props}
    >
      {children}
    </select>
  );
}

type RoundCheckboxProps = {
  id: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
  children: ReactNode;
  className?: string;
};

/** Native checkbox styled as the Figma 22x20 round control. First child = right edge under RTL. */
export function RoundCheckbox({
  id,
  checked,
  onChange,
  children,
  className,
}: RoundCheckboxProps) {
  return (
    <label
      htmlFor={id}
      className={cn(
        "flex w-full cursor-pointer items-center justify-start gap-7 text-lg font-light leading-[1.2] text-sabo-dark/80",
        className,
      )}
    >
      <span className="relative inline-flex h-5 w-[22px] shrink-0 items-center justify-center">
        <input
          id={id}
          type="checkbox"
          checked={checked}
          onChange={(event) => onChange(event.target.checked)}
          className={cn(
            "peer h-5 w-[22px] appearance-none rounded-full border border-sabo-black bg-white shadow-[0_0_3px_rgba(92,123,185,0.25)]",
            "checked:border-sabo-yellow checked:bg-sabo-yellow focus-visible:ring-2 focus-visible:ring-sabo-yellow focus-visible:ring-offset-2",
          )}
        />
        <img
          src={AUTH_IMAGES.checkboxCheck}
          alt=""
          aria-hidden
          className="pointer-events-none absolute h-1.5 w-[7px] opacity-0 peer-checked:opacity-100"
        />
      </span>
      <span>{children}</span>
    </label>
  );
}

export function NextButton({
  onClick,
  disabled,
  className,
}: {
  onClick: () => void;
  disabled?: boolean;
  className?: string;
}) {
  return (
    <button
      type="button"
      aria-label={t("auth.next")}
      disabled={disabled}
      onClick={onClick}
      className={cn(
        "size-[107px] shrink-0 disabled:cursor-not-allowed disabled:opacity-60",
        className,
      )}
    >
      <img
        src={AUTH_IMAGES.buttonNext}
        alt=""
        className="size-full"
        aria-hidden
      />
    </button>
  );
}

type RegisterStepperProps = {
  step: 1 | 2 | 3;
  className?: string;
};

const STEPPER_TOPS = [0, 91, 184] as const;

/**
 * Vertical 3-pill stepper, 333x249 as in Figma. Pills sit flush to the right edge and are
 * rounded on the left only. The active pill is full width, the others are inset 27.63%.
 */
export function RegisterStepper({ step, className }: RegisterStepperProps) {
  const thirdLabel =
    step === 1
      ? t("auth.stepperLoginDetails")
      : step === 2
        ? t("auth.stepperLogin")
        : t("auth.stepperVerify");

  const items: Array<{ n: 1 | 2 | 3; label: string }> = [
    { n: 1, label: t("auth.stepperPersonal") },
    { n: 2, label: t("auth.stepperExtras") },
    { n: 3, label: thirdLabel },
  ];

  return (
    <ol
      dir="rtl"
      className={cn("h-[249px] w-[333px] max-w-full", className ?? "relative")}
      aria-label={t("auth.pageTitle")}
    >
      {items.map((item) => {
        const active = item.n === step;

        return (
          <li
            key={item.n}
            aria-current={active ? "step" : undefined}
            style={{ top: STEPPER_TOPS[item.n - 1] }}
            className={cn(
              "absolute right-0 flex h-[65px] items-center justify-start rounded-l-full pr-[38px] text-[25px] font-bold leading-none",
              active
                ? "left-0 bg-sabo-yellow text-sabo-black"
                : "left-[27.63%] bg-[#ee2418] text-white",
            )}
          >
            {active ? (
              <span className="flex items-center gap-[18px] whitespace-nowrap">
                <span>{t("auth.stepLabel", { n: item.n })}</span>
                <img
                  src={AUTH_IMAGES.stepperDivider}
                  alt=""
                  aria-hidden
                  className="h-8 w-px"
                />
                <span>{item.label}</span>
              </span>
            ) : (
              <span className="whitespace-nowrap">{item.label}</span>
            )}
          </li>
        );
      })}
    </ol>
  );
}

type RoleSpriteProps = {
  role: "shaliach" | "business" | "private_person";
  className?: string;
};

/** Crop one product photo from the Figma roles sprite. */
export function RoleSprite({ role, className }: RoleSpriteProps) {
  const crop =
    role === "shaliach"
      ? { left: "-187.61%", top: "-30.49%" }
      : role === "business"
        ? { left: "-324.38%", top: "-35.35%" }
        : { left: "-49.8%", top: "-27.27%" };

  return (
    <div
      className={cn(
        "relative h-[144px] w-[153px] shrink-0 overflow-hidden",
        className,
      )}
    >
      <img
        src={AUTH_IMAGES.rolesSprite}
        alt=""
        className="pointer-events-none absolute max-w-none"
        style={{
          width: "474.34%",
          height: "170.26%",
          left: crop.left,
          top: crop.top,
        }}
      />
    </div>
  );
}
