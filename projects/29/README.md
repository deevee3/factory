# OnlyHere Cincinnati (project 29)

Local-only discovery for Cincinnati. The app lists places, rituals, and events that
only work in a specific neighborhood — and refuses anything that could be franchised,
scaled, or copied somewhere else.

Revenue model (from the PRD): **Featured Listing — $25/mo per listing**. There are no
ads, no marketplace fees, no shared inventory.

## What is in the app

| Page | Path | Who |
| --- | --- | --- |
| Landing | `/` | public |
| Neighborhood directory | `/directory` (filter: `?neighborhood=slug`) | public |
| Item detail | `/items/{id}` | public |
| Sign in (Albert Pass / WorkOS) | `/login`, `/auth/start`, `/authenticate` | guest |
| Dashboard | `/dashboard` | signed in |
| Saved items | `/saved` (remove: `DELETE /saved/{id}`) | signed in |
| Submit a listing | `/listings/new`, `POST /listings` | signed in |
| Business dashboard + featured story editor | `/business`, `PUT /business/listings/{id}` | signed in |
| Billing / plans / invoice history | `/billing`, `POST /billing/subscribe`, `POST /billing/cancel`, `POST /billing/portal` | signed in |
| Settings (account, WorkOS, branding, DB status) | `/settings`, `PUT /settings` | signed in |

The local-only rule is data, not copy: `local_only_rule_terms` holds the include and
exclude keywords, and `App\Services\LocalOnlyRule` decides which items appear. A submission
is stored, checked against the rule, queued for review (`local_only_submission_reviews`),
and only shown in the directory if it passes.

The featured badge is never claimed in the UI: it comes from the Stripe subscription
status recorded in `local_only_featured_listings` (Cashier webhooks update it).

## Run it

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate       # disconnected mode: SHARED_DB_ENABLED=false uses SQLite
php artisan serve         # http://localhost:8000
```

To run without the shared iMac database, set `SHARED_DB_ENABLED=false` — the app then uses
`SQLITE_DB` (default `database/database.sqlite`) and everything still works.

## Sign-in: the shared Albert Pass WorkOS application

OnlyHere Cincinnati does not have its own WorkOS application. It uses **Albert Pass**
(the shared WorkOS AuthKit application that every factory app signs into), so there is
one client ID and one API key for the whole factory — this app only registers its own
callback URL under it.

1. In the Albert Pass WorkOS application, add this app's URLs:
   - Sign-in callback: `http://localhost:8000/authenticate` (must equal `WORKOS_REDIRECT_URL` exactly)
   - Homepage URL: `http://localhost:8000/`
   - Logout redirect: `http://localhost:8000/`
2. Put the shared values in `.env`: `WORKOS_CLIENT_ID`, `WORKOS_API_KEY`, `WORKOS_REDIRECT_URL`.
3. Visit `/login` and click **Continue with Albert Pass**.

While the placeholders are still in `.env`, `/auth/start` does not call WorkOS: it returns
to `/login` with a message naming the missing variables. Sign-in is the only way in — there
is no local password.

## Billing: this app's own Stripe product

Featured placement is a Stripe subscription, one per featured listing.

1. In Stripe, create the product **OnlyHere Cincinnati — Featured Listing** with a
   recurring price of **$25/mo** and copy the Price ID.
2. Put it in `.env` as `STRIPE_PRICE_FEATURED_LISTING` together with `STRIPE_KEY`,
   `STRIPE_SECRET`, and `STRIPE_WEBHOOK_SECRET`.
3. Point the webhook at `https://your-app-domain/stripe/webhook`
   (locally: `stripe listen --forward-to localhost:8000/stripe/webhook`).
   `App\Providers\AppServiceProvider` listens to `customer.subscription.created`,
   `.updated`, and `.deleted` and updates the listing status, the featured badge, the
   business status, and the user role.

With placeholder keys, `/billing` still renders the plan and says Stripe is not set up;
`POST /billing/subscribe` refuses instead of crashing.

## Per-app database schema

All tables are namespaced `local_only_*`, so every factory app can live in the one shared
Postgres database on the iMac:

`local_only_users`, `local_only_neighborhoods`, `local_only_items`, `local_only_rule_terms`,
`local_only_saves`, `local_only_businesses`, `local_only_featured_listings`,
`local_only_submission_reviews`, plus Cashier's `local_only_sessions` and
`local_only_subscriptions`.

`DB_SCHEMA=onlyhere_cincinnati` is set in `.env`; check the connection with
`php artisan factory:db-status`.

## Branding

Carried from the preproduction branding step in `config/theme.php` (overridable per
environment with `THEME_*` variables): Block Red `#C8102E`, Local Green `#2E7D32`,
Paper White `#F8F9FA`, Street Slate `#334155`, Brick Brown `#7A4F33`, Archivo Black for
headings, IBM Plex Sans for body. The logo is the neighborhood block stamp in
`public/images/logo.svg`.

## Tests

```bash
php artisan test
```

The suite runs against an in-memory SQLite database and covers the rule, the directory,
saves, submissions, the business dashboard, and the full subscribe → webhook → cancel
billing lifecycle (with a test double for Stripe, so no network call is made).
