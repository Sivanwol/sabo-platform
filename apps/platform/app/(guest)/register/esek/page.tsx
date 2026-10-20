import type { Metadata } from "next";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "הרשמת לקוח",
    description: "Sabo — הרשמת לקוח",
    keywords: "sabo,משלוחים",
});

/** Public page `register.esek`. Visual design waits for the new Figma frames. */
export default function Page() {
    return (
        <section>
            <h1>הרשמת לקוח</h1>
            <p data-page-key="register.esek">הרשמת לקוח</p>
        </section>
    );
}
