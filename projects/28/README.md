# 28 — OwnPack: software you actually own

OwnPack sells one-time licenses for tools that run on your own machine. Pay
once, download the installer, keep it. No subscription, no renewal notice, no
feature paywall after purchase.

Spec: [`PRD.md`](PRD.md). Built on the [starter kit](../starter-kit/README.md),
so WorkOS (Albert Pass) sign-in, Stripe billing, and the shared iMac database
are already wired in.

## Pages

| Route | Who | What it does |
|---|---|---|
| `/` | anyone | Landing: the ownership promise, the starter pack and the pilot offer |
| `/catalog`, `/catalog/{slug}` | anyone | Product page: tools included, requirements, license terms, price |
| `/pilot` | signed in | Pilot signup — records the buyer and starts the one-time Stripe charge |
| `/checkout/{product}` | signed in | Stripe Checkout for a one-time payment |
| `/checkout/success`, `/checkout/cancel` | signed in | Purchase result |
| `/licenses` | signed in | The buyer's licenses, keys, download links, expiry dates |
| `/download/{token}` | signed in | Serves the installer from local storage, refuses expired/revoked links |
| `/dashboard` | signed in | Ownership summary: licenses, downloads, last purchase |
| `/billing` | signed in | Orders, refund request, Stripe status |
| `/settings` | signed in | Name/email, admin email, download expiry |
| `/admin/catalog` | admin | Create/edit products, upload installers, publish, edit rules |
| `/admin/licenses` | admin | Refund, revoke, reissue licenses |
| `/admin/settings` | admin | CTA labels, trust line, download expiry, admin email |
| `/admin/audit` | admin | Every admin change, with who and when |

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # shared Postgres (SHARED_DB_ENABLED=true)
php artisan db:seed           # starter pack, pilot, rules
php artisan serve             # http://localhost:8000
```

Local development without the shared database:

```bash
SHARED_DB_ENABLED=false php artisan migrate:fresh --seed
```

### Environment

All values in `.env.example` are placeholders — no real secrets are committed.

| Variable | Meaning |
|---|---|
| `APP_NAME`, `APP_LOGO`, `THEME_*` | OwnPack brand (name, logo, colors, fonts) |
| `DB_SCHEMA` | `ownpack` — namespaces this app's tables in the shared Postgres |
| `SHARED_DB_ENABLED` | `true` = shared iMac Postgres, `false` = local SQLite |
| `WORKOS_CLIENT_ID`, `WORKOS_SECRET`, `WORKOS_CONNECTION` | The shared WorkOS application (Albert Pass) |
| `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` | Stripe keys for this app |
| `STRIPE_PRICE_STARTER_PACK`, `STRIPE_PRICE_PILOT` | One-time price IDs for the two products |
| `OWNPACK_*` | Default prices, CTA labels, trust line, download expiry, admin email |

Nothing hard-codes a URL or host: the app reads `APP_URL` and the database env
vars, so it runs on the iMac or anywhere else unchanged.

## Data model

Migrations create the PRD tables, all prefixed `ownpack_` so they never collide
with another app in the shared database:

`ownpack_products`, `ownpack_product_tools`, `ownpack_rules`,
`ownpack_orders`, `ownpack_licenses`, `ownpack_pilot_signups`,
`ownpack_downloads`, `ownpack_license_events`, `ownpack_admin_actions`,
`ownpack_user_roles`, `ownpack_stripe_products`, `ownpack_settings`,
`ownpack_email_templates`.

A purchase flow is: Stripe webhook (`POST /stripe/webhook`) → order recorded →
license issued with a key and a tokenized download link → license event logged.
Reissuing a license closes the old download link. Refunding marks the order
refunded and revokes the license.

## Tests

```bash
./vendor/bin/phpunit
```

29 feature tests cover the catalog, purchase + fulfillment, downloads
(expiry, revocation, reissue), admin pages, and the failure paths: a guest
reaching a protected page, a non-admin reaching `/admin/*`, Stripe not being
configured yet, and an expired or missing download link.

## PRD verification checklist

- `composer install` exits 0.
- `php -l` passes on every PHP file.
- `php artisan route:list` shows every PRD page.
- `SHARED_DB_ENABLED=false php artisan migrate` runs all migrations.
- `php artisan serve` boots: `/` returns 200, `/dashboard` and `/billing`
  redirect guests to `/login`.
- `./vendor/bin/phpunit` passes.
