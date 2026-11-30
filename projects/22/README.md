# 22 — Handmade Cincinnati (Return to the physical)

Full spec: `PRD.md`. This is a real Laravel 12 app built from the factory
starter kit (`../starter-kit`), not a static prototype: shared Albert Pass
(WorkOS AuthKit) sign-in, Stripe Cashier billing, one action a day picked by
the PRD's selection rule, a server-side proof journal, and Stripe-driven
business featured listings.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=false runs on local SQLite
php artisan serve
```

Open `http://localhost:8000`. The landing page needs no credentials.

## App identity

| Setting | Value |
|---|---|
| `APP_NAME` | Handmade Cincinnati |
| `APP_SLUG` | 22 |
| `DB_SCHEMA` | `app22` (per-app schema in the shared Postgres) |
| Brand | Rust `#A8552E`, Paper `#F7F1E8`, Ink `#241F1A`, Moss `#4F6B52`; Lora + Inter |

Colors and fonts live in `config/theme.php` and can be overridden by env
(`THEME_PRIMARY`, `THEME_ACCENT`, …). The logo is `public/images/logo.svg`.

## Auth

Sign-in uses the **shared Albert Pass WorkOS application** — this app creates
no WorkOS app of its own. Put `WORKOS_CLIENT_ID` and `WORKOS_API_KEY` in
`.env`, and register this app's URLs under that application in the WorkOS
dashboard:

- Sign-in callback: `http://localhost:8000/authenticate` (must match `WORKOS_REDIRECT_URL`)
- Homepage: `http://localhost:8000/`
- Logout redirect: `http://localhost:8000/`

Users are upserted by WorkOS user ID; no password is stored.

## Billing

Two Stripe products, created in Stripe and referenced by Price ID in `.env`:

- Business Featured Listing — `$25/mo` recurring (`STRIPE_PRICE_BUSINESS_LISTING`)
- Cincinnati 30-Action Pack — `$5` one-time (`STRIPE_PRICE_CINCINNATI_PACK`)

Cashier handles `POST /stripe/webhook`. App-specific behaviour (plan label,
featured listing active/failed/expired) is attached to the `WebhookReceived`
event in `AppServiceProvider`, and every event is recorded in
`app22_billing_events`.

**Known limitation — no Stripe account, no keys.** `.env.example` ships
placeholders, so a real Stripe Checkout or a real webhook delivery has not
been exercised here. Every checkout path is guarded: with placeholder keys the
app says "Billing isn't set up yet" instead of calling Stripe, so a user can
never be charged or silently fail. A promo code (`CINCINNATI30`) unlocks the
pack without Stripe.

## Pages

| URL | What it does |
|---|---|
| `/` | Landing: brand, one action preview, sign-in, business listing CTA |
| `/auth/start` | Builds the WorkOS AuthKit authorize URL |
| `/authenticate` | WorkOS callback → user upsert → Laravel session |
| `/logout` | Ends the session |
| `/dashboard` | Next action, neighborhood/goal selectors (live, no reload), proof form, journal preview, pack lock |
| `/dashboard/next` | JSON next action for the selectors |
| `/dashboard/complete` | Saves a proof (note or photo) and advances the streak |
| `/journal` | Completed actions with their proof; add proof later |
| `/journal/{id}/proof` | Attach a note or photo to a completed action |
| `/journal/{id}/photo` | Serve the stored proof photo (owner only) |
| `/settings` | Default neighborhood/goal, promo code unlock |
| `/billing` | Subscription status, subscribe, portal, cancel-at-period-end, retry after a failed payment, Stripe event log |
| `/checkout/success`, `/checkout/cancel` | Stripe Checkout landing points |
| `/listing` | Business featured-listing form (action + neighborhood + nearby place + dates) |
| `/stripe/webhook` | Cashier's webhook endpoint |

## Next-action rule

`app/Services/ActionSelector.php` implements the PRD order exactly:

1. An active featured business listing (this week's Stripe-paid action).
2. The first uncompleted action matching the selected neighborhood and goal.
3. The first uncompleted action in seed order.
4. If everything is done, action ID 1.

Pack actions (ID > 30) stay locked until a promo code is redeemed or the pack
is bought.

## Verification

See `../../.orbi/test.log`. Verified on the build machine (PHP 8.4.27,
Composer 2.11.2):

- `composer install` — exit 0 (Laravel 12.73.0, Cashier 15.8.0, workos-php 4.32.0).
- `php -l` on all 116 project PHP files (vendor excluded) — no syntax errors.
- `php artisan route:list` — 28 routes: 23 app routes plus Cashier's
  `stripe/webhook` and `stripe/payment/{id}`, Laravel's storage routes, and `up`.
- `php artisan migrate:fresh` with `SHARED_DB_ENABLED=false` — 14 migrations
  run on SQLite (the `app22` schema migration no-ops off Postgres); the seed
  migration inserts 32 actions, 7 goal keywords and 1 promo code;
  `factory:db-status` reports DISCONNECTED / sqlite.
- `php artisan test` — 26 passing feature tests (101 assertions).
- Live boot (`php artisan serve`): `/` renders the brand and a seeded action;
  `/dashboard`, `/journal`, `/settings`, `/billing`, `/listing` redirect
  guests to `/login`; `/login` and `/images/logo.svg` return 200;
  `/auth/start` redirects to the WorkOS authorize URL; `/nope` returns 404.

Not verified: a real WorkOS sign-in and a real Stripe checkout/webhook — they
need live credentials this repo does not hold.
