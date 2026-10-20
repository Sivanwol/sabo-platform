# Communication between apps

## Protocols

| From | To | Protocol | Purpose |
|------|-----|----------|---------|
| Browser | platform | HTTPS | Pages, assets |
| platform | platform-api | HTTP JSON | All product data |
| platform-api | domain | gRPC | Persistence and domain rules |
| backoffice | domain | gRPC | Staff CRUD backed by domain |
| backoffice | platform-api | Internal gRPC/RPC (e.g. TCP JSON listener) | Uploads, `InvalidateMarketing`, cache + revalidate |
| platform-api | platform | HTTP POST `/api/revalidate` | On-demand Next cache tags |

There is **no** browser → platform-api for HTML, and **no** platform → domain or platform → backoffice.

## platform ↔ platform-api (HTTP JSON)

**Response envelope** (all public API routes):

```json
{
  "status": true,
  "service": 12345,
  "data": {},
  "errors": [{ "code": "...", "message": "...", "field": "..." }]
}
```

- **`service`** must match the route’s documented `ServiceCode`.
- Next loaders use **`readEnvelope`** and Zod schemas under `apps/platform/lib/`.
- Guest marketing examples: `GET /api/marketing/home`, `/api/marketing/couriers`, `/api/marketing/deliveries`.

Env: **`PLATFORM_API_URL`** on platform (server-side fetch base).

## platform-api ↔ domain (gRPC)

platform-api is the primary caller for user-facing operations. Handlers live under `apps/domain` (e.g. **`MarketingHandler`** for marketing payloads and staff-related marketing data).

backoffice calls the same domain surface for Filament resources — never Eloquent in backoffice.

## backoffice ↔ platform-api (internal)

Staff actions that need app services (file storage, cache flush) go through platform-api’s internal listener (see `grpc-server.php` in platform-api). Example: **`InvalidateMarketing`** flushes `marketing` cache tags and POSTs revalidate to Next.

## Revalidation

- **URL:** `{NEXT_REVALIDATE_URL}` default `http://platform:3000/api/revalidate`
- **Auth:** `REVALIDATE_TOKEN` via Bearer or `x-revalidate-token`
- **Body:** `{ "tags": ["marketing", "seo"] }` (extend tags as loaders adopt them)

## Reference

Field-level and RPC catalog details: [reference/communication.md](./reference/communication.md).
