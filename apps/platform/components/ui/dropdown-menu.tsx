"use client";

import Link from "next/link";
import * as React from "react";

import { cn } from "@/lib/utils";

type DropdownContextValue = {
    open: boolean;
    setOpen: (open: boolean) => void;
};

const DropdownContext = React.createContext<DropdownContextValue | null>(null);

export function DropdownMenu({ children }: { children: React.ReactNode }) {
    const [open, setOpen] = React.useState(false);

    return (
        <DropdownContext.Provider value={{ open, setOpen }}>
            <div className="relative inline-block text-start">{children}</div>
        </DropdownContext.Provider>
    );
}

export function DropdownMenuTrigger({
    className,
    children,
    ...props
}: React.ComponentProps<"button">) {
    const ctx = React.useContext(DropdownContext);

    if (!ctx) {
        throw new Error("DropdownMenuTrigger must be used within DropdownMenu");
    }

    return (
        <button
            type="button"
            className={className}
            aria-expanded={ctx.open}
            onClick={() => ctx.setOpen(!ctx.open)}
            {...props}
        >
            {children}
        </button>
    );
}

export function DropdownMenuContent({
    className,
    align = "start",
    children,
}: {
    className?: string;
    align?: "start" | "end";
    children: React.ReactNode;
}) {
    const ctx = React.useContext(DropdownContext);
    const ref = React.useRef<HTMLDivElement>(null);

    React.useEffect(() => {
        if (!ctx?.open) {
            return;
        }

        const onPointerDown = (event: PointerEvent) => {
            if (event.target instanceof Node && !ref.current?.contains(event.target)) {
                ctx.setOpen(false);
            }
        };

        document.addEventListener("pointerdown", onPointerDown);

        return () => document.removeEventListener("pointerdown", onPointerDown);
    }, [ctx]);

    if (!ctx?.open) {
        return null;
    }

    return (
        <div
            ref={ref}
            className={cn(
                "bg-popover text-popover-foreground absolute top-full z-50 mt-2 min-w-[8rem] overflow-hidden rounded-md border p-1 shadow-md",
                align === "end" ? "left-0" : "right-0",
                className,
            )}
        >
            {children}
        </div>
    );
}

export function DropdownMenuItem({
    className,
    onSelect,
    href,
    children,
    ...props
}: React.ComponentProps<"button"> & { onSelect?: () => void; href?: string }) {
    const ctx = React.useContext(DropdownContext);
    const itemClass = cn(
        "hover:bg-accent focus:bg-accent relative flex w-full cursor-default items-center rounded-sm px-2 py-1.5 text-sm outline-none select-none",
        className,
    );

    if (href) {
        return (
            <Link
                href={href}
                className={itemClass}
                onClick={() => {
                    onSelect?.();
                    ctx?.setOpen(false);
                }}
            >
                {children}
            </Link>
        );
    }

    return (
        <button
            type="button"
            className={itemClass}
            onClick={() => {
                onSelect?.();
                ctx?.setOpen(false);
            }}
            {...props}
        >
            {children}
        </button>
    );
}

export function DropdownMenuGroup({ children }: { children: React.ReactNode }) {
    return <div role="group">{children}</div>;
}

export function DropdownMenuPortal({ children }: { children: React.ReactNode }) {
    return <>{children}</>;
}
