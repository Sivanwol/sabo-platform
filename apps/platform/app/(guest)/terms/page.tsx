import type { Metadata } from "next";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "תנאי שימוש",
    description: "Sabo — תנאי שימוש",
    keywords: "sabo,משלוחים",
});

/** Public page `special.terms`. Visual design waits for the new Figma frames. */
export default function Page() {
    return (
        <section>
            <h1>תנאי שימוש</h1>
            <p data-page-key="special.terms">תנאי שימוש</p>
        </section>
    );
}
