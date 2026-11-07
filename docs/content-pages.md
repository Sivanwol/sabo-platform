# Content pages

Legal, SEO, and CMS-like content follow the same chain as marketing: **backoffice → domain → platform-api → platform**.

## Legal / static guest pages

Next routes under `app/(guest)/`: **terms**, **privacy**, **cookies**, **accessibility**. Copy should eventually load from platform-api (or shared content API) with i18n in `lib/i18n/messages.ts` where static.

## SEO

- Page keys passed to **`loadHead(key)`** (`apps/platform/lib/head.ts`).
- API: **`GET /api/seo/pages/{key}`** returns `{ key, title, …, head }` where `head` is `laravel/head`’s `toArray()` (title suffix, OG/Twitter, JSON-LD). CMS show/preview attach the same `head` on the content payload.
- Next: `headToMetadata` + `<HeadJsonLd>`; content pages keep block-derived JSON-LD (`contentJsonLd`) for FAQ/Video alongside metadata from `head`.
- Use **`generateMetadata`** + `"use cache"` on guest pages where applicable.

## Marketing-managed content

FAQ, recommendations, package pricing, contact settings, showcase deliveries — edited in **backoffice Filament**, stored via **domain**, exposed by **platform-api** marketing endpoints, rendered in **`components/marketing/*`**.

After staff publish: invalidate **`marketing`** (and **`seo`** when tagged) cache; platform-api triggers Next revalidation. See [caching.md](./caching.md).
