# 20 — SprintLoop (learning that keeps up)

Naomi PRD: [PRD.md](PRD.md). GitHub issue names this folder.

A real Laravel app built from the factory starter kit: WorkOS (Albert Pass) sign-in,
Stripe billing, shared iMac-hosted Postgres, and the Sprint Generation Rule stored in
the database.

## Branding (preproduction step, applied)

- Name: **SprintLoop**. Tagline: "Two-week sprints that keep up with the tools your job
  actually uses."
- Palette: Ember `#E4572E`, Slate `#22303A`, Paper `#F7F4EE`, Moss `#2E6F4F` — set in
  `config/theme.php` and overridable through `THEME_*` env vars.
- Type: Space Grotesk (display) + IBM Plex Sans (body), loaded by the layout.
- Mark: `public/images/logo.svg` — a sprint cycle of four chevrons closing with the
  review arrow. Header and billing pages use it.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # seeds the Sprint Generation Rule rows
php artisan factory:db-status
php artisan serve
```

Open `http://localhost:8000`. The landing page, sample sprint preview, and pricing work
without credentials.

To run against the shared iMac Postgres instead of local SQLite, set
`SHARED_DB_ENABLED=true` plus `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`,
and `DB_SCHEMA=sprintloop` in `.env`. The app only connects to the database; it never
installs or manages it.

## Pages

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Sprint model, sample sprint preview, plans, sign-in invite |
| Sign-in | `/login`, `/auth/start`, `/authenticate` | WorkOS AuthKit through the shared Albert Pass application |
| Dashboard | `/dashboard` | Active sprint, progress, next action, billing status |
| Sprint builder | `/sprints/create`, `POST /sprints` | Goal + level + time → rule match → checklist |
| Sprint detail | `/sprints/{id}` | Checklist, resources, checkpoint, artifact form, reflection |
| Artifact review | `/artifacts/{id}` | Submission, review status, reviewer feedback |
| Review queue | `/review-queue` | Paid artifacts waiting for feedback (reviewers only) |
| Settings | `/settings`, `/settings/export` | Profile, plan, CSV sprint history, Stripe portal |
| Billing | `/billing` | Sprint Pass ($49 one-time) and Sprint Membership ($29/month) |

## Data model (shared database, namespaced by `learning_`)

`learning_users`, `learning_sprints`, `learning_user_sprints`, `learning_checklist_items`,
`learning_artifacts`, `learning_reviews`, `learning_reflections`, `learning_subscriptions`,
`learning_billing_events`. Per-app namespacing is `DB_SCHEMA=sprintloop` on Postgres; the
table prefix carries the namespace on SQLite. Cashier keeps its own `subscriptions` /
`subscription_items` tables (shipped by the kit) — `learning_subscriptions` is the app's
own plan/status record that the checkout flow and webhook write.

## Rules implemented

- **Sprint Generation Rule**: keyword map stored on the `learning_sprints` rows; no match
  → the Data Analytics Beginner fallback row, and the app says so.
- **Progress**: completed items / total items × 100, saved in `learning_user_sprints.progress_percent`.
- **Next action**: checkpoint + artifact complete → book the next sprint; checkpoint not
  complete → submit the artifact; checkpoint done but no artifact → attach the evidence.
- **Artifact status**: `submitted` → `reviewed` only when a reviewer saves feedback for a
  paid learner. Free learners submit but cannot be reviewed.
- **Sprint status**: `active` → `completed` → `reviewed`.
- **Reflections**: saved in `learning_reflections`, not browser-only.

## Identity and shared services

- **WorkOS**: one shared Albert Pass application for every factory app. SprintLoop
  registers only its own callback/redirect URLs under it — no per-app WorkOS app, client
  ID, or API key. `WORKOS_CLIENT_ID` / `WORKOS_API_KEY` in `.env` are placeholders.
- **Stripe**: SprintLoop's own products and prices (`STRIPE_PRICE_SPRINT_PASS`,
  `STRIPE_PRICE_MEMBERSHIP`) plus its own webhook secret. Cashier serves
  `POST /stripe/webhook`; `AppServiceProvider` listens on Cashier's `WebhookReceived`
  event to mirror plan/status into `learning_subscriptions` and log every event in
  `learning_billing_events` (with a retry, and a logged failure if it still fails).
- **Reviewers**: emails listed in `REVIEWER_EMAILS` get `role=reviewer` on sign-in.

Nothing secret is committed — `.env` is gitignored and `.env.example` holds only
placeholders.

## Tests

```bash
php artisan migrate --seed     # against SQLite in disconnected mode
./vendor/bin/phpunit           # tests/Feature/SprintLoopTest.php, tests/Feature/BillingTest.php
```

29 feature tests / 116 assertions cover the landing page and its database-failure message,
guest redirects, the Albert Pass sign-in redirect and its failure message, rule matching,
the fallback note, progress recalculation, artifact submission, the failed-upload retry
path, review gating for free vs paid learners, the reviewer-only queue, CSV export,
ownership checks, and the Stripe webhook mirror (active → past_due → cancelled, plus the
retry-and-log path for a failed webhook). There is no CI workflow in this repository, so
the local suite is the test authority.

## Honest verification notes

- Verified: `composer install` (exit 0), `php -l` on all 71 project PHP files, `pint` clean
  on the app files, `php artisan route:list` (every PRD page resolves),
  `php artisan migrate --seed` in disconnected SQLite mode, `php artisan factory:db-status`,
  the feature suite, and a live boot (`php artisan serve`):
  - `GET /` → 200, showing "Sample sprint: Data Analytics (Beginner, 5 hrs/week)" and the
    seeded checkpoint/task text
  - `GET /login` → 200; `GET /dashboard`, `/billing`, `/sprints/create` → 302 to `/login`
  - `GET /auth/start` → 302 to
    `https://api.workos.com/user_management/authorize?...&provider=authkit`
  - With `SHARED_DB_ENABLED=true` and an unreachable host, `GET /` returns Laravel's
    connection-error page (SQLSTATE[08006] ... could not translate host name
    "imac-db-host"); the landing-page guard shows "The shared database is not reachable
    right now. Run php artisan factory:db-status to check the connection." when the rule
    query fails
- Not verified (needs real credentials): an actual WorkOS sign-in through Albert Pass and
  a real Stripe Checkout + webhook delivery with test keys. The code is written against
  the installed Cashier 15.8.0 and workos-php 4.x sources, and the webhook mirror is exercised
  by dispatching Cashier's `WebhookReceived` event in tests.
