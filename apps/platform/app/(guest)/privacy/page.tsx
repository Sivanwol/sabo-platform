import type { Metadata } from "next";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "פרטיות",
    description: "Sabo — פרטיות",
    keywords: "sabo,משלוחים",
});

/** Public page `special.privacy`. Visual design waits for the new Figma frames. */
export default function Page() {
    return (
        <section>
            <h1>פרטיות</h1>
            <p data-page-key="special.privacy">פרטיות</p>
        </section>
    );
}
