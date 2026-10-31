import type { Metadata } from "next";
import { RegistrationFlow } from "@/components/auth/registration-flow";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "הרשמת לקוח",
    description: "Sabo — הרשמת לקוח",
    keywords: "sabo,משלוחים",
});

/** Public page `register.esek` — passwordless registration (source=esek). */
export default function Page() {
    return (
        <RegistrationFlow
            initialSource="esek"
            title="הרשמת לקוח"
        />
    );
}
