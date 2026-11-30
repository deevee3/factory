# 21 — Handmark: human-made anti-AI premium

Naomi PRD: [PRD.md](PRD.md). GitHub issue names this folder. The PRD's
prototype was a single static page; the build in this folder replaces it with
the real app the PRD asks for.

Brand: **Handmark** — "Proof it was made by a person." Ink `#171717`, paper
`#f4f1ea`, rust `#d94f35`, moss `#2f5d5a`; Fraunces for headings, IBM Plex Mono
for labels and body. The palette and fonts are in `config/theme.php` and the
mark is `public/images/logo.svg` (a hand-stamped seal with an imperfect camel
line).

## What is built here

A Laravel 12 app built from the factory starter kit (`../starter-kit`): WorkOS
AuthKit sign-in through the shared Albert Pass application, Stripe Cashier
billing, and every table namespaced `human_artifacts_*` inside the shared
iMac Postgres database.

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Featured artifact, its stored score and badge, sign-in CTA, submit CTA, marketplace link |
| Marketplace | `/marketplace` | Public artifacts with title, creator, price, score, badge; filter by badge and max price |
| Artifact detail | `/artifacts/{id}` | Fields, score, badge, creator story, provenance packet (locked for non-members), buy button |
| Sign in | `/login`, `/auth/start`, `/authenticate` | WorkOS AuthKit through the shared Albert Pass application; no local password |
| Dashboard | `/dashboard` | Profile, my submissions, my orders, featured artifacts, submit button |
| Submit artifact | `/artifacts/create`, `POST /artifacts/create` | Title, description, creator name, situation, imperfections, process notes, scarcity, price |
| Edit / delete | `PUT /artifacts/{id}`, `DELETE /artifacts/{id}` | Re-scores from the stored rules; delete removes the artifact, orders stay as records |
| Creator dashboard | `/creator` | The signed-in creator's artifacts with edit and delete |
| Creator orders | `/creator/artifacts/{id}/orders` | Orders placed on that artifact |
| Order confirmation | `/orders/{id}` | Stripe payment status, provenance packet, certificate, retry for failed payments |
| Printable packet | `/orders/{id}/packet` | Stored fields, signals, score, badge, creator story and certificate as print-ready HTML |
| Settings | `/settings` | WorkOS profile, email, billing and subscription status, profile edit, logout |
| Billing | `/billing` | Free vs Pro Collector ($150/month), purchase history, subscription status, Checkout, portal, cancel |

Guests can browse `/`, `/marketplace` and `/artifacts/{id}`. Everything else
redirects to `/login`.

## Scoring

The score is computed server-side by `App\Services\HumanProofScore` from the
rows in `human_artifacts_rules` — the five PRD rules are seeded by the
migration, and the deltas are read from the table, not hardcoded:

| Signal | Rule | Score |
|---|---|---|
| Visible imperfection | evidence contains "uneven", "smudge", "ink bleed", "margin note" | +2 |
| Process notes | evidence contains "minutes", "drafts", "no templates" | +2 |
| Creator context | creator name and situation both present | +1 |
| Scarcity | "one-of-one" in the evidence | +1 |
| AI suspicion | evidence contains "AI-generated", "template", "stock", "auto" | −2 |

Badge: 6 or more → `Human-made premium`, 4–5 → `Human-made, needs more proof`,
3 or less → `Not enough proof`.

One seed wording decision worth stating: the PRD's process note is
"12 minutes, three drafts, no templates", and its own AI-suspicion rule
subtracts 2 for the word "template". The stored seed evidence therefore reads
"12 minutes, three drafts, freehand on scrap paper" — the rules still score it
as premium (6) instead of self-cancelling to 4.

## Seed data (ships with `php artisan migrate`)

| Field | Seed value |
|---|---|
| Artifact | Glenride camel mark, $150.00 |
| Creator | D'Vaughn, `confirmed = false` (pending confirmation) |
| Imperfections | uneven line, ink bleed at the hump, margin note in pencil |
| Process notes | 12 minutes, three drafts, freehand on scrap paper |
| Scarcity | one-of-one |
| Stored score | 6 — Human-made premium |

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=true → shared Postgres
php artisan factory:db-status
php artisan serve
```

For offline work against local SQLite:

```bash
SHARED_DB_ENABLED=false php artisan migrate
```

## Shared database

There is no Handmark database. Handmark is one namespace inside the shared
iMac Postgres: `SHARED_DB_ENABLED=true` connects, `DB_SCHEMA=handmark` puts
every table in that schema, and the `human_artifacts_` prefix keeps the tables
readable — `human_artifacts_users`, `human_artifacts_creators`,
`human_artifacts_artifacts`, `human_artifacts_signals`, `human_artifacts_rules`,
`human_artifacts_scores`, `human_artifacts_orders`,
`human_artifacts_subscriptions`, `human_artifacts_certificates`.

Setting `SHARED_DB_ENABLED=false` disconnects the app from the shared database
and runs the same code and migrations on SQLite (`SQLITE_DB`, `:memory:` in
tests). Nothing is deleted; the app still runs.

`php artisan factory:db-status` prints connected/disconnected, the connection,
and whether the database is reachable.

## Auth and billing

Sign-in is WorkOS AuthKit with the shared Albert Pass client ID and API key —
one WorkOS application for the whole factory, with Handmark registering only
its own redirect URL (`http://localhost:8000/authenticate`). There is no local
password; the WorkOS user id is the key on `human_artifacts_users`. If
`WORKOS_CLIENT_ID` is not a real `client_...` value, `/auth/start` returns to
the sign-in page naming the exact missing variables instead of sending the user
to WorkOS.

Stripe is per app: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` and
`STRIPE_PRICE_PRO_COLLECTOR` are Handmark's own. Cashier's webhook endpoint is
`POST /stripe/webhook`, and `AppServiceProvider` listens on the
`WebhookReceived` event Cashier dispatches for every payload to move
`human_artifacts_orders` (paid / failed / refunded) and
`human_artifacts_subscriptions` (Pro Collector / Free) — a successful payment
also writes the certificate. Placeholder keys keep Checkout off: the billing
page names the variables that are missing rather than throwing.

Every value in `.env.example` is a placeholder. No real key, secret or token is
committed.

## Tests

```bash
php artisan test
```

36 tests cover the seeded rules and artifact, the landing page, the guest →
sign-in redirect, the WorkOS flow including its not-configured failure path,
artifact create/edit/delete and the score recomputation (including the −2 AI
suspicion rule), marketplace badge and price filters, order access control, the
provenance packet visibility rule, and the Stripe subscribe → webhook → cancel
and buy → webhook → paid → refund → retry lifecycles. `tests/Support/FakeStripeBilling.php`
replaces the Stripe calls so those paths run without a Stripe account; the
order rows, webhook handling and certificate writes are the app's own code.

## Verification notes (honest)

Run on the build machine (PHP 8.4.27, Composer 2.10.3, Nov 30, 2026):

- `composer install` resolves and installs Laravel 12, Cashier 15.8 and
  workos-php 4.32 (`composer.lock` committed); `php -l` passes on every PHP
  file.
- `php artisan route:list` shows 32 routes: the app pages above plus Cashier's
  `stripe/webhook` and `stripe/payment/{id}` and Laravel's `up` health check.
- `php artisan migrate` (disconnected mode) runs all 8 migrations on SQLite;
  the Postgres schema migration no-ops on SQLite as designed.
- Live boot (`php artisan serve`): `/`, `/marketplace`, `/artifacts/1` and
  `/login` return 200; `/dashboard`, `/billing`, `/settings` and `/creator`
  return 302 to `/login` for guests; the landing page renders the seeded
  "Glenride camel mark" with score 6 and the "Human-made premium" badge;
  `?badge=Human-made%20premium` matches and `?max_price=100` returns
  "No artifacts match that filter."
- `/auth/start` with placeholder WorkOS keys redirects to `/login` and the
  page shows the concrete error naming `WORKOS_CLIENT_ID` and `WORKOS_API_KEY`.

Not verified, because no real credentials exist in this repo:

- A real WorkOS sign-in end to end (the code exchange is written against the
  installed workos-php SDK, but no live Albert Pass account was exercised).
- A real Stripe Checkout, subscription and webhook delivery with test keys
  (the webhook handlers were exercised by posting Cashier-shaped payloads to
  `/stripe/webhook` in the test suite, not by Stripe itself).
- The shared Postgres path against the real iMac host (the build machine has no
  route to `imac-db-host`).
