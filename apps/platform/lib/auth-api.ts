import { ServiceCode } from "@sabo/ts-contracts";
import { useEffect, useState } from "react";
import { readCookie, writeCookie } from "./board-cookies";
import { readEnvelope, type Envelope } from "./envelope";

export const SABO_SESSION_COOKIE = "sabo_session";
export const SESSION_MAX_AGE_SECONDS = 60 * 60 * 24 * 7;
export const REGISTER_DRAFT_STORAGE_KEY = "sabo_register_draft_v1";
export const REGISTER_DRAFT_TTL_MS = SESSION_MAX_AGE_SECONDS * 1000;

export type RegistrationSource = "shaliach" | "esek";
export type AuthRole = "shaliach" | "business" | "private_person";
export type AuthGender = "male" | "female" | "other";

export type CustomerUser = {
    id: string;
    public_number: string;
    name: string;
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    user_type: string;
    account_type: string;
    unlimited_access: boolean;
    status: string;
    birth_date: string;
    gender: string;
    address_line: string;
    created_at: string;
};

export type ImpersonationInfo = {
    active: boolean;
    impersonator: { id: string; name: string; email: string } | null;
    impersonated: CustomerUser | null;
    started_at: string;
    return_url: string;
};

export type CustomerSession = {
    session_token: string;
    expires_at: string;
    user: CustomerUser;
    impersonation?: ImpersonationInfo | null;
};

export type SendOtpResult = {
    cooldown_seconds: number;
    phone: string;
    email: string;
    first_name: string;
    expires_minutes: number;
    channel: string;
};

export type RegistrationDraft = {
    savedAt: number;
    source: RegistrationSource;
    step: number;
    first_name: string;
    last_name: string;
    phone: string;
    email: string;
    birth_date: string;
    gender: AuthGender | "";
    address_line: string;
    terms_accepted: boolean;
    marketing_opt_in: boolean;
};

function apiBase(): string {
    const base = process.env.NEXT_PUBLIC_PLATFORM_API_URL;
    if (!base) {
        throw new Error("NEXT_PUBLIC_PLATFORM_API_URL is not configured");
    }
    return base.replace(/\/$/, "");
}

/** True when the browser can call platform-api auth endpoints. */
export function authApiConfigured(): boolean {
    return Boolean(process.env.NEXT_PUBLIC_PLATFORM_API_URL);
}

export function getSessionToken(): string | null {
    return readCookie(SABO_SESSION_COOKIE);
}

export function setSessionToken(token: string): void {
    writeCookie(SABO_SESSION_COOKIE, token, SESSION_MAX_AGE_SECONDS);
}

export function clearSessionToken(): void {
    writeCookie(SABO_SESSION_COOKIE, "", 0);
}

export function loadRegistrationDraft(
    source: RegistrationSource,
): RegistrationDraft | null {
    if (typeof window === "undefined") {
        return null;
    }

    try {
        const raw = window.localStorage.getItem(REGISTER_DRAFT_STORAGE_KEY);
        if (!raw) {
            return null;
        }
        const draft = JSON.parse(raw) as RegistrationDraft;
        if (
            draft.source !== source ||
            !draft.savedAt ||
            Date.now() - draft.savedAt > REGISTER_DRAFT_TTL_MS
        ) {
            return null;
        }
        return draft;
    } catch {
        return null;
    }
}

export function saveRegistrationDraft(draft: RegistrationDraft): void {
    if (typeof window === "undefined") {
        return;
    }
    window.localStorage.setItem(
        REGISTER_DRAFT_STORAGE_KEY,
        JSON.stringify({ ...draft, savedAt: Date.now() }),
    );
}

export function clearRegistrationDraft(): void {
    if (typeof window === "undefined") {
        return;
    }
    window.localStorage.removeItem(REGISTER_DRAFT_STORAGE_KEY);
}

type AuthFetchOptions = {
    method?: "GET" | "POST";
    body?: Record<string, unknown>;
    includeSession?: boolean;
};

async function authFetch<T>(
    path: string,
    expectedService: number,
    options: AuthFetchOptions = {},
): Promise<T> {
    const method = options.method ?? "GET";
    const token = getSessionToken();
    const headers: Record<string, string> = {
        Accept: "application/json",
    };

    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    let body: string | undefined;
    if (method !== "GET") {
        headers["Content-Type"] = "application/json";
        const payload = { ...(options.body ?? {}) };
        if (options.includeSession !== false && token && payload.session_token === undefined) {
            payload.session_token = token;
        }
        body = JSON.stringify(payload);
    }

    const response = await fetch(`${apiBase()}${path}`, {
        method,
        headers,
        body,
        credentials: "include",
    });

    const envelope = (await response.json()) as Envelope<T>;
    return readEnvelope(envelope, expectedService);
}

function rememberSession(session: CustomerSession): CustomerSession {
    if (session.session_token) {
        setSessionToken(session.session_token);
    }
    return session;
}

export async function saveRegisterDraft(
    payload: Omit<RegistrationDraft, "savedAt">,
): Promise<{ user_id: string; onboarding_expires_at: string }> {
    return authFetch("/api/auth/register/draft", ServiceCode.GUEST_REGISTER_DRAFT_SAVE, {
        method: "POST",
        includeSession: false,
        body: {
            registration_source: payload.source,
            first_name: payload.first_name,
            last_name: payload.last_name,
            phone: payload.phone,
            email: payload.email,
            birth_date: payload.birth_date,
            gender: payload.gender,
            address_line: payload.address_line,
            terms_accepted: payload.terms_accepted,
            marketing_opt_in: payload.marketing_opt_in,
            step: payload.step,
        },
    });
}

export async function sendRegisterCode(input: {
    phone: string;
    email: string;
}): Promise<SendOtpResult> {
    return authFetch("/api/auth/register/send-code", ServiceCode.GUEST_REGISTER_SEND_CODE, {
        method: "POST",
        includeSession: false,
        body: input,
    });
}

export async function verifyRegisterCode(input: {
    identifier: string;
    code: string;
}): Promise<CustomerSession> {
    const session = await authFetch<CustomerSession>(
        "/api/auth/register/verify-code",
        ServiceCode.GUEST_REGISTER_VERIFY_CODE,
        { method: "POST", includeSession: false, body: input },
    );
    return rememberSession(session);
}

export async function selectRegisterRole(role: AuthRole): Promise<CustomerSession> {
    const session = await authFetch<CustomerSession>(
        "/api/auth/register/role",
        ServiceCode.GUEST_REGISTER_SELECT_ROLE,
        { method: "POST", body: { role } },
    );
    return rememberSession(session);
}

export async function sendLoginCode(identifier: string): Promise<SendOtpResult> {
    return authFetch("/api/auth/login/send-code", ServiceCode.GUEST_AUTH_LOGIN_SEND_CODE, {
        method: "POST",
        includeSession: false,
        body: { identifier },
    });
}

export async function verifyLoginCode(input: {
    identifier: string;
    code: string;
}): Promise<CustomerSession> {
    const session = await authFetch<CustomerSession>(
        "/api/auth/login/verify-code",
        ServiceCode.GUEST_AUTH_LOGIN_VERIFY_CODE,
        { method: "POST", includeSession: false, body: input },
    );
    return rememberSession(session);
}

export async function fetchSession(): Promise<CustomerSession> {
    return authFetch("/api/auth/session", ServiceCode.GUEST_AUTH_SESSION_SHOW, {
        method: "GET",
    });
}

export async function logoutSession(): Promise<void> {
    try {
        await authFetch("/api/auth/logout", ServiceCode.GUEST_AUTH_LOGOUT, {
            method: "POST",
        });
    } finally {
        clearSessionToken();
    }
}

export async function stopImpersonation(): Promise<{ return_url: string; status: string }> {
    const result = await authFetch<{ return_url: string; status: string }>(
        "/api/auth/impersonation/stop",
        ServiceCode.GUEST_AUTH_IMPERSONATE_STOP,
        { method: "POST" },
    );
    clearSessionToken();
    return result;
}

export async function suspendImpersonatedUser(input: {
    reason?: string;
    reason_category?: string;
}): Promise<{ return_url: string; status: string }> {
    const result = await authFetch<{ return_url: string; status: string }>(
        "/api/auth/impersonation/suspend",
        ServiceCode.GUEST_AUTH_IMPERSONATE_SUSPEND,
        {
            method: "POST",
            body: {
                reason: input.reason ?? "",
                reason_category: input.reason_category ?? "other",
            },
        },
    );
    clearSessionToken();
    return result;
}

export function roleBadgeKey(user: Pick<CustomerUser, "user_type" | "unlimited_access">): string {
    switch (user.user_type) {
        case "shaliach":
            return "auth.roleBadgeShaliach";
        case "business":
            return "auth.roleBadgeBusiness";
        case "private_person":
            return "auth.roleBadgePrivate";
        default:
            return "auth.roleBadgeUnknown";
    }
}

/** Logs out (clearing the cookie even when the API call fails), then navigates to `to`. */
export async function logoutAndLeave(
    router: { replace: (href: string) => void },
    to = "/",
): Promise<void> {
    try {
        await logoutSession();
    } catch {
        // cookie is already cleared by logoutSession's finally block
    }
    router.replace(to);
}

/** Current customer session, fetched once when a session cookie exists. Client components only. */
export function useSessionUser(): { session: CustomerSession | null; loading: boolean } {
    const [session, setSession] = useState<CustomerSession | null>(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        if (!getSessionToken() || !authApiConfigured()) {
            setLoading(false);
            return;
        }
        let cancelled = false;
        fetchSession()
            .then((next) => !cancelled && setSession(next))
            .catch(() => clearSessionToken())
            .finally(() => !cancelled && setLoading(false));
        return () => {
            cancelled = true;
        };
    }, []);

    return { session, loading };
}
