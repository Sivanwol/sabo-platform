# Content pages

Legal, SEO, and CMS-like content follow the same chain as marketing: **backoffice → domain → platform-api → platform**.

## Legal / static guest pages

Next routes under `app/(guest)/`: **terms**, **privacy**, **cookies**, **accessibility**. Copy should eventually load from platform-api (or shared content API) with i18n in `lib/i18n/messages.ts` where static.

## SEO

- Page keys passed to **`loadSeo(key)`** (`apps/platform/lib/load-seo.ts`).
- API: **`GET /api/seo/pages/{key}`** with envelope `ServiceCode` for guest SEO show.
- Use **`generateMetadata`** + `"use cache"` on guest pages where applicable.

## Marketing-managed content

FAQ, recommendations, package pricing, contact settings, showcase deliveries — edited in **backoffice Filament**, stored via **domain**, exposed by **platform-api** marketing endpoints, rendered in **`components/marketing/*`**.

After staff publish: invalidate **`marketing`** (and **`seo`** when tagged) cache; platform-api triggers Next revalidation. See [caching.md](./caching.md).
