import type { Metadata } from "next";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "הרשמת שליח",
    description: "Sabo — הרשמת שליח",
    keywords: "sabo,משלוחים",
});

/** Public page `register.shaliach`. Visual design waits for the new Figma frames. */
export default function Page() {
    return (
        <section>
            <h1>הרשמת שליח</h1>
            <p data-page-key="register.shaliach">הרשמת שליח</p>
        </section>
    );
}
