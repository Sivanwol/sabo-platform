import type { Metadata } from "next";
import { RegistrationFlow } from "@/components/auth/registration-flow";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "הרשמת שליח",
    description: "Sabo — הרשמת שליח",
    keywords: "sabo,משלוחים",
});

/** Public page `register.shaliach` — passwordless registration (source=shaliach). */
export default function Page() {
    return (
        <RegistrationFlow
            initialSource="shaliach"
            title="הרשמת שליח"
        />
    );
}
