# Communication reference

Quick lookup for agents and implementers. Normative overview: [../communication.md](../communication.md).

## Envelope (HTTP)

| Field | Type | Notes |
|-------|------|--------|
| `status` | boolean | `false` when `errors` non-empty or business failure |
| `service` | int | `ServiceCode` from `@sabo/ts-contracts` / PHP enum |
| `data` | object \| null | Payload when successful |
| `errors` | array | `{ code: ErrorCode, message, field? }` |

Next: `apps/platform/lib/envelope.ts` → `readEnvelope(body, expectedServiceCode)`.

## platform-api guest marketing (examples)

| Method | Path | ServiceCode (concept) |
|--------|------|------------------------|
| GET | `/api/marketing/home` | Guest marketing home |
| GET | `/api/marketing/couriers` | Guest marketing courier landing |
| GET | `/api/marketing/deliveries` | Guest marketing deliveries list |

Routes: `apps/platform-api/routes/api.php`. Controller: `MarketingController`. Domain: `apps/domain/app/Grpc/MarketingHandler.php`.

## Cache tags

| Layer | Tag | When cleared |
|-------|-----|----------------|
| platform-api Redis | `marketing` | `InvalidateMarketing`, marketing controller tagged remember |
| Next fetch cache | `marketing` | `load-marketing.ts` `next.tags` |
| Next fetch cache | `seo` | Intended for SEO loaders when tagged |

Revalidate endpoint: `apps/platform/app/api/revalidate/route.ts`.

## Internal platform-api RPC (backoffice caller)

Listener env: **`PLATFORM_API_GRPC_LISTEN`** (default `tcp://0.0.0.0:9002`). Caller header: `caller: BACKOFFICE`.

| RPC | Effect |
|-----|--------|
| `UploadFile` | File storage via platform-api `FileStorage` |
| `InvalidateMarketing` | Flush marketing cache; POST revalidate to Next |

## Env vars (common)

| Variable | App | Role |
|----------|-----|------|
| `PLATFORM_API_URL` | platform | Base URL for server fetches |
| `REVALIDATE_TOKEN` | platform, platform-api | Shared secret for revalidate |
| `NEXT_REVALIDATE_URL` | platform-api | Next revalidate URL |
