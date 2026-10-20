import { randomUUID } from "node:crypto";

/** Headers so platform → platform-api requests share one Nightwatch / log trail. */
export function correlationHeaders(
    incoming?: Headers | null,
): Record<string, string> {
    const fromIncoming =
        incoming?.get("x-correlation-id") ??
        incoming?.get("correlation-id") ??
        incoming?.get("x-request-id");
    const id = fromIncoming && fromIncoming.trim() !== "" ? fromIncoming : randomUUID();

    return {
        "X-Correlation-ID": id,
        "X-Request-ID": id,
        "Correlation-ID": id,
    };
}
