# Old repo map (`simple_deliver_platform` → Sabo monorepo)

Mapping for the **marketing homepage** and related staff tooling. Other domains will get their own rows as they migrate.

## Marketing (guest)

| Old (`simple_deliver_platform`) | New (Sabo) |
|----------------------------------|------------|
| Inertia React marketing pages (`resources/js/pages`, guest routes) | **`apps/platform`** Next.js — `app/(guest)/`, `components/marketing/` |
| `MarketingHomeController` (invokable `/`, `couriers()` `/couriers`) | **`platform-api`** `MarketingController` + **`domain`** `MarketingHandler` |
| Inertia payload built in Laravel controller | JSON envelope from platform-api; **`loadMarketingHome` / `loadMarketingCouriers`** in platform |
| Route `/couriers` | Next **`/shaliach`** (see `lib/marketing-routes.ts`) |
| Filament FAQ, recommendations, marketing config | **`apps/backoffice`** Filament resources (gRPC to domain) |
| Direct Eloquent in monolith | **`domain`** only |

## Do not port

- Inertia middleware or Blade layouts for marketing in platform-api.
- New Filament pages that render customer marketing UI.
- Next.js calling domain or backoffice directly.

## Verification hints

- Old: `route:list` → `MarketingHomeController`.
- New: platform-api `GET /api/marketing/home`; platform guest routes; backoffice staff edits trigger cache invalidation + Next revalidate.

See [../platform-frontend.md](../platform-frontend.md) and [../chain-of-responsibility.md](../chain-of-responsibility.md).
