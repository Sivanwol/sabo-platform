"use client";

import { useRef } from "react";
import { cn } from "@/lib/utils";

const LENGTH = 5;

type OtpInputProps = {
  value: string;
  onChange: (code: string) => void;
  disabled?: boolean;
  label: string;
  id?: string;
  size?: "register" | "login";
};

/** Five single-digit boxes with paste + keyboard navigation (Figma OTP step). */
export function OtpInput({
  value,
  onChange,
  disabled = false,
  label,
  id = "otp",
  size = "register",
}: OtpInputProps) {
  const refs = useRef<Array<HTMLInputElement | null>>([]);
  const digits = Array.from({ length: LENGTH }, (_, i) => value[i] ?? "");

  function setDigit(index: number, digit: string) {
    const next = digits.slice();
    next[index] = digit;
    onChange(next.join("").slice(0, LENGTH));
  }

  function focusAt(index: number) {
    refs.current[index]?.focus();
    refs.current[index]?.select();
  }

  return (
    <fieldset className="w-full" disabled={disabled}>
      <legend className="sr-only">{label}</legend>
      <div
        className={cn(
          "flex justify-center",
          size === "register" ? "gap-[9px]" : "gap-[7.5px]",
        )}
        dir="ltr"
      >
        {digits.map((digit, index) => (
          <input
            key={`${id}-${index}`}
            ref={(node) => {
              refs.current[index] = node;
            }}
            id={index === 0 ? id : undefined}
            inputMode="numeric"
            autoComplete={index === 0 ? "one-time-code" : "off"}
            maxLength={1}
            value={digit}
            aria-label={`${label} ${index + 1}`}
            className={cn(
              "border-0 bg-[#f3f4f5] text-center text-2xl font-semibold text-sabo-dark outline-none focus-visible:ring-2 focus-visible:ring-sabo-yellow",
              size === "register"
                ? "h-[72px] w-[56px] rounded-[7px] sm:h-[103px] sm:w-[82px]"
                : "h-[64px] w-[52px] rounded-[6px] sm:h-[88px] sm:w-[70px]",
            )}
            onChange={(event) => {
              const raw = event.target.value.replace(/\D/g, "");
              if (raw.length > 1) {
                const pasted = raw.slice(0, LENGTH);
                onChange(pasted);
                focusAt(Math.min(pasted.length, LENGTH - 1));
                return;
              }
              setDigit(index, raw.slice(-1));
              if (raw) {
                focusAt(Math.min(index + 1, LENGTH - 1));
              }
            }}
            onKeyDown={(event) => {
              if (event.key === "Backspace" && !digits[index] && index > 0) {
                event.preventDefault();
                setDigit(index - 1, "");
                focusAt(index - 1);
              }
              if (event.key === "ArrowLeft" && index > 0) {
                event.preventDefault();
                focusAt(index - 1);
              }
              if (event.key === "ArrowRight" && index < LENGTH - 1) {
                event.preventDefault();
                focusAt(index + 1);
              }
            }}
            onPaste={(event) => {
              event.preventDefault();
              const pasted = event.clipboardData
                .getData("text")
                .replace(/\D/g, "")
                .slice(0, LENGTH);
              if (!pasted) {
                return;
              }
              onChange(pasted);
              focusAt(Math.min(pasted.length, LENGTH - 1));
            }}
          />
        ))}
      </div>
    </fieldset>
  );
}

export const OTP_LENGTH = LENGTH;
