# 34 — Clear Plate (food and toxin awakening)

Naomi PRD: [PRD.md](PRD.md). Built from the factory starter kit (`../starter-kit`):
a real Laravel 12 app, not a static page.

## What is built here

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Hero, the core loop, the rule table read from `ft_rules`, three sample items, pricing, "Sign in with Albert Pass" |
| Sign in | `/login`, `/auth/start`, `/authenticate` | WorkOS AuthKit through the shared Albert Pass application |
| Dashboard | `/dashboard` | Today's concern, saved items, next swap, feeling trend, "Add item" |
| Item lookup | `/items`, `POST /items` | Search or add a food/product/habit; the rule engine scores it server-side |
| Item detail | `/items/{id}` | Flags, score band, plain concern, safer swap, Save and "Try swap" |
| Swap plan | `/plans`, `POST /plans`, `POST /plans/steps/{id}/done` | Turn one swap into a weekly plan with a reminder day; mark steps done |
| Feeling tracker | `/tracker`, `POST /feelings` | Log energy, digestion, skin, mood (1–5) plus a note |
| History | `/history` | Filter saved items, swaps, and logs by item, flag, or date; delete rows |
| Settings | `/settings`, `PUT /settings`, `/settings/export`, `DELETE /settings/data` | Profile, plan status, CSV export (Pilot), delete personal data |
| Billing | `/billing`, `POST /billing/subscribe`, `/billing/cancel`, `/billing/portal` | Free vs Pilot $9/mo, Stripe Checkout, cancel, portal |
| Help | `/help` | Scoring explained, "not medical advice", support email |

Stripe's webhook endpoint is `POST /stripe/webhook` (handled by Cashier); the
`WebhookReceived` listener in `AppServiceProvider` is this app's own handling.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=false → local SQLite
php artisan serve
```

`php artisan factory:db-status` prints whether the app is connected to the shared
database, which connection it uses, and whether the users table exists.

## Shared database

Against the shared iMac Postgres when `SHARED_DB_ENABLED=true`, namespaced by
`DB_SCHEMA=clear_plate` with every table prefixed `ft_`:
`ft_users`, `ft_items`, `ft_rules`, `ft_keyword_rules`, `ft_user_items`,
`ft_swaps`, `ft_plans`, `ft_plan_steps`, `ft_feeling_logs`, `ft_subscriptions`.
Cashier's own `subscriptions`/`subscription_items` tables are shipped by the kit —
do not publish Cashier's migrations on top of them.

Set `SHARED_DB_ENABLED=false` to work offline on SQLite; the code does not change.

The PRD's day-one seed data — the six rules, the keyword map, and the 15 sample
items — ships inside the migrations, so `php artisan migrate` alone populates the app.

## Auth and billing

Sign-in uses the shared Albert Pass WorkOS client id and API key: one WorkOS
application for the whole factory, with Clear Plate registering only its own
callback URL (`${APP_URL}/authenticate`, production
`https://food-toxin-awakening.local/authenticate`). There is no local password.
If `WORKOS_CLIENT_ID` is not a real `client_...` value, `/auth/start` returns to
the sign-in page naming the missing variables instead of sending the user to WorkOS.

Stripe is per-app: the Pilot plan is $9/mo (`STRIPE_PRICE_PILOT`). Subscribing
creates a `ft_subscriptions` row in `pending` state and sends the user to Stripe
Checkout; the webhook sets it to `active` and flips `ft_users.plan_status` to
`paid`, unlocking the full item database, unlimited saves, weekly plans, full
history, and export. Cancel sets `cancelled` and drops the account back to free —
existing data stays for review. Placeholder keys keep checkout off and the billing
page says so rather than failing.

Feature gating: free = sample items, 5 saved items, 1 swap plan, 3 feeling logs,
no export. All values are placeholders in `.env.example`; no real key, secret or
token is committed anywhere.

## Brand

Clear Plate: Sage `#2E5A44`, Clay `#D97757`, Oat `#F3E8D8`, Ink `#1F2937`; Fraunces
for headings, Inter for UI; the mark is an open plate with three fork tines and a
leaf (`public/images/logo.svg`). Voice is plain and non-fearful: "watch this",
"try this swap" — never "danger" or "diagnosis".

## Tests

```bash
php artisan test
```

Covers the landing page and seed data, guest redirects, the WorkOS flow and its
not-configured failure path, the rule engine against the PRD keyword map, lookup
and add, save/swap/plan/complete, feeling logs and history filters, free-plan
gating, the Stripe subscribe → webhook → cancel lifecycle, export, and data
deletion.
