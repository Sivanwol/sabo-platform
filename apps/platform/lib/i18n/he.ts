import { messages } from "./messages";

type Vars = Record<string, string | number>;

function resolve(path: string): unknown {
    const candidates = [path, `common.${path}`];

    for (const candidate of candidates) {
        let current: unknown = messages;

        for (const segment of candidate.split(".")) {
            if (current === null || typeof current !== "object") {
                current = undefined;
                break;
            }

            current = (current as Record<string, unknown>)[segment];
        }

        if (typeof current === "string") {
            return current;
        }
    }

    return undefined;
}

/** Static Hebrew copy for marketing (mirrors Laravel `he` locale keys). */
export function t(key: string, vars?: Vars): string {
    const raw = resolve(key);

    if (typeof raw !== "string") {
        return key;
    }

    if (!vars) {
        return raw;
    }

    return raw.replace(/\{\{(\w+)\}\}/g, (_, name: string) =>
        vars[name] !== undefined ? String(vars[name]) : `{{${name}}}`,
    );
}
