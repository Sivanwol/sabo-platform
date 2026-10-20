/** ponytail: naive class join — upgrade to tailwind-merge if conflicting utilities show up. */
export function cn(...inputs: Array<string | false | null | undefined>): string {
    return inputs.filter(Boolean).join(" ");
}
