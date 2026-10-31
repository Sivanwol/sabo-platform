"use client";

import type { InputHTMLAttributes, ReactNode, SelectHTMLAttributes } from "react";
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

/** Stacked Figma photo layers behind registration steps. */
export function AuthRegisterBackground() {
    return (
        <div aria-hidden className="pointer-events-none absolute inset-0 overflow-hidden">
            <img
                src={AUTH_IMAGES.bgBoxes}
                alt=""
                className="absolute inset-0 size-full object-cover"
            />
            <img
                src={AUTH_IMAGES.bgRoad}
                alt=""
                className="absolute inset-0 size-full object-cover"
            />
        </div>
    );
}

export function AuthLogo({
    className,
    textSrc = AUTH_IMAGES.logoText,
    symbolClassName,
    textClassName,
    /** Dark panel: Figma exports the wordmark as #152217; invert so it reads on green. */
    onDark = false,
}: {
    className?: string;
    textSrc?: string;
    symbolClassName?: string;
    textClassName?: string;
    onDark?: boolean;
}) {
    return (
        <div className={cn("flex flex-col items-center", className)}>
            <img
                src={AUTH_IMAGES.logoSymbol}
                alt=""
                className={cn("h-[43px] w-[65px] object-contain object-top", symbolClassName)}
            />
            <img
                src={textSrc}
                alt="SABO"
                className={cn(
                    "mt-1 h-5 w-[55px]",
                    onDark && "brightness-0 invert",
                    textClassName,
                )}
            />
        </div>
    );
}

type PillFieldProps = {
    id: string;
    label: string;
    children: ReactNode;
    className?: string;
};

/** Label + 62px pill control shell (Figma registration/login fields). */
export function PillField({ id, label, children, className }: PillFieldProps) {
    return (
        <div className={cn("flex w-full flex-col items-end gap-2", className)}>
            <label
                htmlFor={id}
                className="text-right text-xl font-medium text-sabo-dark/80"
            >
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
        <select className={cn(pillControlClass, "appearance-none", className)} {...props}>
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

/** Native checkbox styled as the round Figma control. */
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
                "flex cursor-pointer items-center justify-end gap-3 text-lg font-light text-sabo-dark/80",
                className,
            )}
        >
            <span className="text-right leading-[1.2]">{children}</span>
            <span className="relative inline-flex size-5 shrink-0 items-center justify-center">
                <input
                    id={id}
                    type="checkbox"
                    checked={checked}
                    onChange={(event) => onChange(event.target.checked)}
                    className={cn(
                        "peer size-5 appearance-none rounded-full border border-sabo-black bg-white shadow-[0_0_3px_rgba(92,123,185,0.25)]",
                        "checked:border-sabo-yellow checked:bg-sabo-yellow",
                    )}
                />
                <img
                    src={AUTH_IMAGES.checkboxCheck}
                    alt=""
                    aria-hidden
                    className="pointer-events-none absolute size-1.5 opacity-0 peer-checked:opacity-100"
                />
            </span>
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

/** Vertical 3-pill registration stepper matching Figma label variants per step. */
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
            className={cn(
                "flex w-[333px] max-w-full flex-col gap-2",
                className,
            )}
            aria-label={t("auth.pageTitle")}
        >
            {items.map((item) => {
                const active = item.n === step;
                return (
                    <li
                        key={item.n}
                        aria-current={active ? "step" : undefined}
                        className={cn(
                            "flex h-[62px] items-center justify-end rounded-full px-5 text-[25px] font-bold leading-none",
                            active
                                ? "w-full bg-sabo-yellow text-sabo-black"
                                : "ms-[27%] w-[73%] bg-sabo-red text-white",
                        )}
                    >
                        {active ? (
                            <span className="flex items-center gap-3 whitespace-nowrap">
                                <span>{item.label}</span>
                                <img
                                    src={AUTH_IMAGES.stepperDivider}
                                    alt=""
                                    aria-hidden
                                    className="h-8 w-px"
                                />
                                <span>
                                    {t("auth.stepLabel", { n: item.n })}
                                </span>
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
