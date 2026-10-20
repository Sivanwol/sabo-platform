import { revalidateTag } from "next/cache";
import { NextResponse } from "next/server";
import { z } from "zod";
import { isRevalidateAuthorized } from "@/lib/revalidate-auth";

const bodySchema = z.object({
    tags: z.array(z.string().min(1)).min(1),
});

export async function POST(request: Request): Promise<NextResponse> {
    const secret = process.env.REVALIDATE_TOKEN;
    const authorization = request.headers.get("authorization");
    const headerToken = request.headers.get("x-revalidate-token");

    if (!isRevalidateAuthorized(authorization, headerToken, secret)) {
        return NextResponse.json({ ok: false, error: "unauthorized" }, { status: 401 });
    }

    let json: unknown;

    try {
        json = await request.json();
    } catch {
        return NextResponse.json({ ok: false, error: "invalid_json" }, { status: 400 });
    }

    const parsed = bodySchema.safeParse(json);

    if (!parsed.success) {
        return NextResponse.json({ ok: false, error: "invalid_body" }, { status: 400 });
    }

    for (const tag of parsed.data.tags) {
        revalidateTag(tag, "max");
    }

    return NextResponse.json({ ok: true, tags: parsed.data.tags });
}
