# Pages and URLs

All public URLs are served by **`apps/platform`**. API paths below are server-side only (`PLATFORM_API_URL`).

## Guest (Next)

| Path | Page key / notes |
|------|------------------|
| `/` | Home (marketing payload via `/api/marketing/home` when wired) |
| `/shaliach` | Courier audience (`/api/marketing/couriers`) |
| `/esek` | Customer / business board entry |
| `/register/shaliach` | Courier registration |
| `/register/esek` | Business registration |
| `/terms`, `/privacy`, `/cookies`, `/accessibility` | Legal / a11y content pages |

Marketing internal links: `lib/marketing-routes.ts` (`couriers` → `/shaliach`, `board` → `/esek`).

## platform-api (JSON, not browser)

Prefix **`/api/`** — e.g. `marketing/home`, `marketing/couriers`, `marketing/deliveries`, `seo/pages/{key}`.

## Staff

**backoffice** Filament panel — separate host/path in deployment; not linked as customer navigation from Next marketing chrome.

## SEO

`loadHead(key)` → `GET /api/seo/pages/{key}` returns raw fields plus a resolved `head` document from `laravel/head` (`Head::toArray()`). Next maps that with `headToMetadata` / `<HeadJsonLd>` — Next owns `<head>`; platform-api never returns rendered HTML tags.
