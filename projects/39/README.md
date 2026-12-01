# 39 — Attention-span recovery ("Still Here")

Naomi PRD: PRD.md. GitHub issue names this folder. The PRD's prototype sketch
was a single static page; the build in this folder is the real app the PRD asks
for, built from the factory starter kit (`../starter-kit`).

## What is built here

A Laravel 12 app for the PRD's core loop: pick one thing, run a focus session,
log every distraction, end with a saved reflection and a next action. Sessions,
pack purchases, pack templates, reflection rules and preferences all live in
the database — the browser only holds the transient timer while a session is
open.

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | The problem, the loop, the sample content types and reflection rules read from the database, and the sign-in call to action |
| Sign in | `/login`, `/auth/start`, `/authenticate` | WorkOS AuthKit sign-in through the shared Albert Pass application; `POST /logout` ends the session |
| Dashboard | `/dashboard` | Current focus target, recent sessions, pack status, and the "Start session" form |
| Focus session | `POST /sessions`, `/sessions/{id}` | Creates the session row, runs the elapsed-time timer, `POST /sessions/{id}/distraction` increments `distraction_count`, `POST /sessions/{id}/end` saves completion and the rule-based reflection |
| Session history | `/history` | The signed-in user's sessions, filtered by content type and date (`?content_type=`, `?from=`, `?to=`) |
| Delete session | `DELETE /history/{session}` | Removes the row |
| Export history | `/history/export` | CSV built from the stored rows — pack-only |
| Pack | `/pack`, `POST /pack/items/{item}/start` | Seven-day templates, visible only while a purchase is `paid`; "Start this template" creates a session with the preset duration and the pack item reference |
| Settings | `/settings`, `PUT /settings` | Name, default content type, default duration, and the two distraction button labels |
| Billing | `/billing`, `POST /billing/buy-pack` | Plan table, pack status, receipts, and Stripe Checkout for the $19 pack; `/checkout/success` and `/checkout/cancel` are the Checkout return paths |
| Stripe webhook | `POST /stripe/webhook` | Handled by Cashier; this app listens to `WebhookReceived` to set purchase status and `paid_pack` |

Seed data ships in the migrations, so `php artisan migrate` alone gives the app
working content on day one: the four PRD content types (Movie 120, Book chapter
30, Article 15, Podcast 45), the three reflection rules (0 → "You stayed
present.", 1-3 → "You noticed drift and kept going.", 4+ → "You logged drift;
next session: 25 min."), and the seven pack items for days 1-7.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=false → local SQLite
php artisan serve
```

`php artisan factory:db-status` prints whether the app is connected to the
shared database, which connection it is using, and whether the app's tables
exist.

## Shared database

The app uses the shared iMac Postgres when `SHARED_DB_ENABLED=true`, namespaced
by `DB_SCHEMA=attention_repair` with every table prefixed `attention_repair_`
(`attention_repair_users`, `attention_repair_sessions`,
`attention_repair_content_types`, `attention_repair_pack_items`,
`attention_repair_pack_purchases`, `attention_repair_reflection_rules`,
`attention_repair_settings`). Apps sharing one database never collide.

Set `SHARED_DB_ENABLED=false` to work offline against SQLite; the app code does
not change. If the shared host is unreachable, `factory:db-status` reports the
connection error instead of pretending the app is healthy.

## Auth and billing

Sign-in is WorkOS AuthKit with the shared Albert Pass client id and API key —
one WorkOS application for the whole factory, and this app registers only its
own redirect URL under it. There is no per-app WorkOS application and no local
password. If `WORKOS_CLIENT_ID` / `WORKOS_API_KEY` are still placeholders,
`/auth/start` returns to the sign-in page naming the missing variables instead
of sending the user to WorkOS.

Stripe is per-app. There is one product: the $19 one-time "Finish-a-book pack"
(product key `attention_repair_pack`, price id in `STRIPE_PRICE_PACK`). There is
no recurring plan, so there is nothing to cancel — a refund is the only way
back. `POST /billing/buy-pack` records a `pending` purchase and opens Stripe
Checkout; the Cashier webhook marks it `paid` (unlocking templates, pack
sessions and CSV export, and setting `paid_pack = true`), `failed` (pack stays
locked, checkout can be retried), or `refunded` (pack access is revoked, saved
sessions stay). Placeholder keys keep checkout off and the billing page says
which env values are missing.

Placeholders only — no real keys, secrets or tokens are committed.

## Branding

Applied through `config/theme.php` (overridable in `.env`): Still Here, Ink
`#14232C`, Ember `#E45735`, Paper `#F6F1E8`, Moss `#2E6F57`, Source Serif 4 for
headings and reflections, IBM Plex Sans for UI, and the vertical-line-with-dot
mark at `public/images/logo.svg`. The voice is "notice, log, continue".

## Tests

```bash
php artisan test
```

Covers the seeded content types, rules and pack items, the landing page, the
guest → `/login` redirect for every protected route, the WorkOS authorize URL
and its not-configured failure path, session create → distraction → end with
the saved elapsed time and rule-based reflection, history filters and delete,
CSV export gating, the pack checkout → webhook → unlock / failed / refund
lifecycle, and settings validation.
