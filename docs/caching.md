# Caching

Two layers: **platform-api** (Redis tagged cache) and **Next** (fetch cache tags + optional `"use cache"`).

## Marketing tag

| Location | Mechanism |
|----------|-----------|
| `platform-api` `MarketingController` | `Cache::tags(['marketing'])->remember(...)` |
| `apps/platform/lib/load-marketing.ts` | `fetch(..., { next: { tags: ['marketing'] } })` |

When staff changes marketing content, **backoffice** calls platform-api **`InvalidateMarketing`**, which:

1. Flushes Redis `marketing` tags (fallback: full cache flush).
2. POSTs to Next **`/api/revalidate`** with `{ "tags": ["marketing", "seo"] }`.

## SEO tag

Revalidation already sends **`seo`**. Tag SEO fetches in `load-seo.ts` when adding persistent cache there so revalidate clears metadata.

## Secrets

- **`REVALIDATE_TOKEN`** must match between platform and platform-api.
- **`NEXT_REVALIDATE_URL`** — platform-api → platform (default `http://platform:3000/api/revalidate` in Docker).

## Related

- [platform-frontend.md](./platform-frontend.md#revalidation)
- [reference/communication.md](./reference/communication.md)
