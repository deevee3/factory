# 38 — Hangover Ledger (betting and day-trading hangover recovery)

PRD: `PRD.md`. A Laravel 12 app built on the factory starter kit (`starter-kit/`):
WorkOS AuthKit sign-in (the shared Albert Pass application), Stripe Cashier
billing, the shared iMac-hosted Postgres with a per-app namespace, and the
Hangover Ledger brand in `config/theme.php`.

The app logs a loss, prices the whole hangover (loss + platform fee +
hours × hourly value + missed opportunity), flags repeat-loss risk from logs
in the last 7 days, and puts one boundary action between the user and the
next click.

## Brand

| Item | Value |
|---|---|
| Name | Hangover Ledger |
| Tagline | Log the loss. See the real cost. Pause before the next click. |
| Palette | Ink `#121417`, Signal `#E45735`, Cool `#2E7D6B`, Paper `#F4F1EA` |
| Type | Space Grotesk (headings), IBM Plex Sans (body) |
| Logo | `public/images/logo.svg` |

Set the values in `.env` (`APP_NAME`, `APP_TAGLINE`, `APP_LOGO`, `THEME_*`)
or edit `config/theme.php`; the layout reads them.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan factory:db-status
php artisan serve
```

Open `http://localhost:8000`. The landing page needs no account.

To verify without the shared database, set `SHARED_DB_ENABLED=false` in
`.env`; the app then runs on `storage/database.sqlite` with the same
migrations and pages.

Sign-in and checkout need real credentials that this repo does not
contain: the shared Albert Pass `WORKOS_CLIENT_ID` / `WORKOS_API_KEY`, and
this app's own `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`,
`STRIPE_PRICE_RECOVERY`, `STRIPE_PRICE_PILOT`. With the placeholder values
still in `.env`, sign-in and checkout say so instead of failing.

## Pages

| Route | Page | Access |
|---|---|---|
| `/` | Landing: value proposition, cost formula, seeded Marcus result, plan table | public |
| `/login`, `/auth/start`, `/authenticate`, `/logout` | WorkOS AuthKit sign-in | public |
| `/dashboard` | Latest log, cost breakdown, risk flag, recommended cooldown, quick log | signed in |
| `/logs/create`, `POST /logs`, `DELETE /logs/{id}` | Log a hangover, delete a mislog | signed in |
| `/cooldown`, `/cooldown/{loss}`, `POST /cooldown/{loss}/action`, `POST /cooldown/actions/{id}/complete` | Pick one boundary action, mark it complete | signed in |
| `/logbook` | All logs, filter by platform, trigger, date | paid |
| `/deposit-limits`, `POST /deposit-limits`, `POST /deposit-limits/{id}/set`, `DELETE /deposit-limits/{id}` | Deposit-limit due list | paid |
| `/weekly-review` | Week's logs, completed pauses, overdue limits, history | paid |
| `/settings` | Display name, hourly value, log list | signed in |
| `/billing`, `POST /billing/subscribe`, `POST /billing/pilot`, `POST /billing/portal`, `POST /billing/cancel` | Plan status, checkout, payment history | signed in |
| `POST /stripe/webhook` | Cashier's endpoint; the app's listener reads the same payloads | public (signature-verified) |

## Data model (all tables namespaced, prefix `hangover_`)

`hangover_users` (WorkOS identity, `plan`, `default_hourly_value`, Cashier
columns), `hangover_losses`, `hangover_platform_fees`, `hangover_rules`,
`hangover_risk_flags`, `hangover_cooldown_actions`, `hangover_deposit_limits`,
`hangover_weekly_reviews`, `hangover_billing_events`, plus Cashier's
`subscriptions` / `subscription_items` and Laravel's sessions, cache and jobs
tables. `database/migrations/2026_12_01_000003_...` seeds the Marcus row from
the PRD: plan `recovery`, one log ($120, 3 h, $25/h, $50 missed, anger), a
platform fee table, the risk rules, a due deposit limit, and a weekly review.

`config/database.php` picks the connection from `SHARED_DB_ENABLED`: `true`
uses the shared Postgres with `DB_SCHEMA=hangover_ledger` as this app's
namespace, `false` uses local SQLite. Nothing else changes.

## Plan gating

`RequirePaidPlan` guards `/logbook`, `/deposit-limits` and `/weekly-review`.
`plan` is set by the Stripe webhook listener in `AppServiceProvider`:
`customer.subscription.created|updated` → `recovery` (or `free` when the
subscription is not active), `customer.subscription.deleted` → `free`,
`invoice.payment_failed` → `free` with a `past_due` row on the billing page,
`checkout.session.completed` in `payment` mode → `pilot` seat with the
organisation from the checkout metadata. Logs and the current recommendation
survive a cancellation; only the paid pages lock.

## Verification

Run on the build machine (PHP 8.3.6, Composer 2.11.2, Laravel 12.73.0,
Cashier 15.8.0, workos-php 4.32.0), with `SHARED_DB_ENABLED=false`:

- `composer install` — exit 0, `composer.lock` committed.
- `php -l` on every PHP file in the project — 61 files, no syntax errors.
- `php artisan migrate:fresh --force` — exit 0, all tables created in SQLite.
- `php artisan route:list` — exit 0, all app routes plus Cashier's
  `stripe/webhook` and `stripe/payment/{id}`.
- `php artisan test` — 46 tests, 210 assertions, all passing: the cost
  formula against the Marcus seed, the 0/1/2-loss risk rule, the
  `>= $100` priority rule, the WorkOS sign-in path, subscription unlock and
  lock, cancellation reverting to free, deposit-limit create/set, weekly
  review aggregation, and the pilot seat.
- Live HTTP journey against `php artisan serve` (`GET`/`POST` with curl):
  landing page 200 as a guest; every protected page 302 to `/login` for a
  guest; `/auth/start` builds the WorkOS authorize URL from the installed
  SDK; with a session for the seeded Marcus, the dashboard shows
  `$255.00` for the PRD row (`$120.00 loss + $10.00 fee + $75.00 time +
  $50.00 missed opportunity`), the cooldown page stores a boundary action and
  marks it complete, the logbook filters by platform, a due deposit limit is
  marked set, the weekly review aggregates the week, and a log with a missing
  amount is rejected with "The loss amount field is required."
- Stripe webhook path, signed with `openssl` using `STRIPE_WEBHOOK_SECRET`
  and verified by Stripe's own `WebhookSignature` library: a valid signature
  returns 200 and sets the plan; no signature returns 403; a tampered
  signature returns 403; `invoice.payment_failed` sets `free` and locks
  `/logbook`, `/deposit-limits`, `/weekly-review` (302) and blocks a second
  log on the free plan; re-subscribing unlocks them; `customer.subscription.deleted`
  locks them again; a `checkout.session.completed` payment opens a pilot seat
  that unlocks the paid pages without a subscription.
- Billing failure paths with placeholder keys return a clear message on the
  billing page instead of an exception: "Stripe is not configured for this
  app yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and
  STRIPE_PRICE_RECOVERY in .env" and "No Stripe account is attached to this
  user yet."

Not verified, because no real credentials exist in this repo: a live WorkOS
sign-in, a live Stripe Checkout subscription or pilot payment, and the shared
Postgres path on the iMac (`DB_SCHEMA=hangover_ledger` was only exercised
through its Postgres guard).
