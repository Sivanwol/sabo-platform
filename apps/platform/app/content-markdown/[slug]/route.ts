import { loadContentMarkdown } from "@/lib/load-content";

/** Target of the `/{slug}.md` rewrite in middleware. Markdown comes from the domain, same page as the HTML route. */
export async function GET(
    _request: Request,
    { params }: { params: Promise<{ slug: string }> },
): Promise<Response> {
    const { slug } = await params;
    const markdown = await loadContentMarkdown(slug);

    if (markdown === null) {
        return new Response("Not found\n", { status: 404, headers: { "content-type": "text/plain; charset=utf-8" } });
    }

    return new Response(markdown, { headers: { "content-type": "text/markdown; charset=utf-8" } });
}
