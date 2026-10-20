import { ServiceCode } from "@sabo/ts-contracts";
import { correlationHeaders } from "./correlation";
import { readEnvelope } from "./envelope";
import { metadataFor, type SeoFields } from "./seo";

/** Loads SEO for a page key from platform-api. Falls back when the API is not configured. */
export async function loadSeo(key: string): Promise<SeoFields> {
    const base = process.env.PLATFORM_API_URL;
    if (!base) {
        return { title: key, description: key };
    }

    const response = await fetch(`${base}/api/seo/pages/${key}`, {
        headers: correlationHeaders(),
    });
    const body = (await response.json()) as {
        status: boolean;
        service: number;
        data: SeoFields | null;
        errors: { code: never; message: string }[];
    };

    return readEnvelope(body, ServiceCode.GUEST_SEO_PAGE_SHOW);
}

export { metadataFor };
