import { ServiceCode } from "@sabo/ts-contracts";
import { readEnvelope, type Envelope } from "../envelope";
import { contentFooterSchema, type ContentFooter } from "./types";

/** Browser-visible footer fetch for pages that render on the client (courier landing, login). */
export async function fetchContentFooterClient(): Promise<ContentFooter> {
    const base = process.env.NEXT_PUBLIC_PLATFORM_API_URL;

    if (!base) {
        return { links: [] };
    }

    try {
        const response = await fetch(`${base}/api/content/footer`);
        const body = (await response.json()) as Envelope<unknown>;

        return contentFooterSchema.parse(readEnvelope(body, ServiceCode.GUEST_FOOTER));
    } catch {
        return { links: [] };
    }
}
