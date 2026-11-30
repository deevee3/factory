# 14 — One obsessive recommender

Naomi PRD: PRD.md. GitHub issue names this folder. The PRD re-scoped this
prototype from a single HTML page to the real app the PRD asks for: a Laravel 12
app built from the factory starter kit (`../starter-kit`) with WorkOS sign-in,
Stripe billing, and the shared iMac database.

**One Confident Pick** — "One pick, no noise. A human curator answers your ask
in 24 hours." Marcus signs in, pays, submits city/occasion/budget/vibe/dietary/time,
the deterministic matcher suggests a row from the curator's table, D'Vaughn
confirms or edits the pick, and Marcus rates it.

## What is built here

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Public pitch, sample picks read from `recommender_recommendations`, the $5 / $15 pricing, and the sign-in CTA |
| Sign in | `/login`, `/auth/start`, `/auth/workos/callback` | WorkOS AuthKit through the shared Albert Pass application |
| Dashboard | `/dashboard` | Saved taste profile, recent asks, access status, the ask form, and "Unlock asks" for users without access |
| Ask | `POST /asks` | Saves a pending request in `recommender_requests`; without access it is saved as a draft and sent to billing with the retry reason |
| Request detail | `/asks/{id}` | Submitted fields, deterministic suggested pick, curator status, rating, and curator notes |
| Recommendation | `/asks/{id}/recommendation` | The curator's final pick and reason, with yes/no rating buttons |
| History | `/history` | Every ask for the signed-in user, filtered by status, city, occasion, and rating |
| Curator queue | `/curator/queue`, `POST /curator/queue/{ask}/answer`, `POST /curator/queue/{ask}/note` | D'Vaughn answers a request from the suggested row or writes one, and marks it answered |
| Recommendation library | `/library`, `POST /library`, `PUT /library/{id}`, `DELETE /library/{id}` | Curator edits the seed rows; every edit changes future matching |
| Settings | `/settings`, `PUT /settings` | Taste tags, dietary need, budget preference, saved city |
| Billing | `/billing`, `/billing/subscribe`, `/billing/portal`, `/billing/cancel` | Stripe one-time $5 pick or $15/mo unlimited; access is granted from the webhook |
| Invoices | `/invoices` | Stripe invoice records and the access grants each payment unlocked |
| Health | `/health` | App status plus the database connection state |

Access rules, straight from the PRD: a `single` grant unlocks exactly one ask,
an `active` `unlimited` subscription unlocks as many as wanted, and no access
means the ask is stored as a draft and the user is sent to billing.

Matching is deterministic row matching, never an algorithm or live search: exact
match on city, occasion, budget band, vibe and dietary need first; if nothing
matches, the fallback relaxes dietary need, then vibe, then budget band, while
city and occasion stay standing. The order comes from `recommender_rules`
(`fallback_order`), so a curator can change it without touching code. No pick is
invented — an unmatched ask is reported as "no row matched".

Seed data ships in the migrations: the 15 PRD recommendation rows, the 5 rules,
the default taste tags, the app settings, and D'Vaughn's curator role.
`php artisan migrate` alone gives the app a working library on day one.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=false → local SQLite
php artisan serve
```

`php artisan factory:db-status` prints whether the app is connected to the shared
database, which connection it is using, and whether the app's tables exist.

## Shared database

The app runs against the shared iMac Postgres when `SHARED_DB_ENABLED=true`, with
every table namespaced by the `recommender_` prefix inside the app's own schema
(`DB_SCHEMA=one_confident_pick`): `recommender_users`, `recommender_requests`,
`recommender_picks`, `recommender_recommendations`, `recommender_ratings`,
`recommender_rules`, `recommender_profiles`, `recommender_curators`,
`recommender_subscriptions`, `recommender_access_grants`, `recommender_invoices`,
`recommender_activity_log`, `recommender_tags`, `recommender_curator_notes`,
`recommender_settings`. Apps sharing one database never collide.

`/health` reports the connection state:

```bash
curl http://localhost:8000/health
# {"status":"ok","app":"One Confident Pick","database":{"shared_db_enabled":false,
#  "connection":"sqlite","schema":"one_confident_pick","reachable":true,
#  "requests_table":true}}
```

Set `SHARED_DB_ENABLED=false` to work offline against SQLite; the app code does
not change.

## Auth and billing

Sign-in is WorkOS AuthKit using the shared Albert Pass by Glenride client id and
API key — one WorkOS application for the whole factory, with this app registering
only its own redirect URL (`/auth/workos/callback`). No local password is stored.
If `WORKOS_CLIENT_ID` is not a real `client_...` value, `/auth/start` returns to
the sign-in page naming the exact missing variables instead of sending the user to
WorkOS.

Stripe is per-app: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`,
`STRIPE_PRICE_SINGLE` and `STRIPE_PRICE_UNLIMITED` are this app's own products, and
Cashier's webhook endpoint is `POST /stripe/webhook` (signature-verified). Webhook
events for `customer.subscription.created` / `updated` / `deleted` and
`payment_intent.succeeded` set `recommender_subscriptions.status`, write an
invoice, and issue the access grant. Placeholder values keep checkout off and the
billing page says so instead of failing.

Placeholders only — no real keys, secrets or tokens are committed.

## Tests

```bash
php artisan test
```

Covers the seed rows and the landing page, the guest → sign-in redirect, the
WorkOS flow and its not-configured failure path, an ask without access (draft
saved, sent to billing with the retry reason), the single credit unlocking exactly
one ask, unlimited unlocking several, the deterministic matcher (exact match,
fallback order, city/occasion never relaxed, curator-added rows), the curator
queue and library edits, ratings and history filters, profile settings, and the
Stripe subscribe → webhook → cancel lifecycle against a signed webhook payload.
