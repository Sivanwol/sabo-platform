import * as React from "react";

import { cn } from "@/lib/utils";

type ButtonProps = React.ComponentProps<"button"> & {
    variant?: "default" | "ghost" | "outline";
};

export function Button({
    className,
    variant = "default",
    type = "button",
    ...props
}: ButtonProps) {
    return (
        <button
            type={type}
            className={cn(
                "inline-flex items-center justify-center gap-2 rounded-md text-sm font-medium transition-colors disabled:pointer-events-none disabled:opacity-50",
                variant === "default" && "bg-primary text-primary-foreground shadow-xs hover:bg-primary/90",
                variant === "ghost" && "hover:bg-accent hover:text-accent-foreground",
                variant === "outline" &&
                    "border border-input bg-background shadow-xs hover:bg-accent hover:text-accent-foreground",
                className,
            )}
            {...props}
        />
    );
}
