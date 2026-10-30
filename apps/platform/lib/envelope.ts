import { ServiceCode, type ErrorCode } from "@sabo/ts-contracts";

/** One HTTP response from platform-api. */
export type Envelope<T> = {
    status: boolean;
    service: number;
    data: T | null;
    errors: { code: ErrorCode; message: string; field?: string }[];
};

/** Reads the envelope and branches on the generated service code. */
export function readEnvelope<T>(body: Envelope<T>, expected: number): T {
    if (body.service !== expected || !body.status || body.data === null) {
        // Deploy races and HTML/404 proxies often omit `errors` entirely.
        throw new Error(body.errors?.[0]?.code ?? "INTERNAL");
    }
    return body.data;
}

export { ServiceCode };
