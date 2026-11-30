# Rampwork — exit ramp from fake email jobs (factory project 13)

Scores the tasks you actually did this week, names the theater pattern behind
them, and turns that into one real deliverable you can show a manager or a
recruiter. Built on the factory Laravel starter kit: WorkOS AuthKit sign-in,
Stripe billing, and the shared iMac-hosted database.

## Pages (all from PRD.md)

| Page | Route | Who |
|---|---|---|
| Landing | `/` | visitor |
| Sample audit | `/sample` | visitor |
| Sign-in | `/login` → WorkOS AuthKit | visitor |
| Dashboard | `/dashboard` | signed in |
| Audit (7-day task table) | `/audit` | signed in |
| Exit plan | `/exit-plan` | signed in |
| Artifact | `/artifacts` | signed in |
| Review request | `/reviews/{id}` | signed in |
| Audit history | `/audits` | signed in |
| Settings | `/settings` | signed in |
| Billing | `/billing` | signed in |
| Review queue | `/review-queue` | staff role only |

## Run it locally

```bash
cd projects/13
composer install
cp .env.example .env
php artisan key:generate
SHARED_DB_ENABLED=false php artisan migrate     # local SQLite, no DB server needed
php artisan serve                               # http://localhost:8000
php artisan test
```

For the shared iMac database, set `SHARED_DB_ENABLED=true` and the `DB_*` keys.
Every table is namespaced `exit_ramp_*` and `DB_SCHEMA=exit_ramp` puts the app
in its own schema inside the shared database.

## What has to be configured for the real product

- **WorkOS (shared Albert Pass application)**: `WORKOS_CLIENT_ID`,
  `WORKOS_API_KEY`, and register only this app's redirect URL
  (`${APP_URL}/authenticate`) under the one shared WorkOS app. There is no
  per-app WorkOS application. Until these are set, sign-in reports the missing
  configuration instead of pretending to work.
- **Stripe (per app)**: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`,
  plus the two one-time Price IDs `STRIPE_PRICE_EXIT_PLAN` ($99) and
  `STRIPE_PRICE_REVIEW` ($126). Checkout is a one-time Stripe Checkout session
  (no subscriptions). Cashier's webhook endpoint is `POST /stripe/webhook`;
  `AppServiceProvider` listens for Cashier's `WebhookReceived` events to mark
  orders paid (unlocking the exit plan), failed (retry button), or refunded
  (unlock reversed, review request cancelled).

## Rules the app implements

- Score per task: real 0, theater 1, unclear 0.5.
- Fake-work score = sum of task scores ÷ number of tasks × 100.
- Pattern = first keyword rule (by priority) whose keyword appears in the task
  text; no match means no pattern.
- Top patterns: most frequent first, ties broken by keyword priority.
- Exit plan: the top pattern maps to deliverable, skill, and role from
  `exit_ramp_deliverables`.

Seed data ships in the migrations: 7 keyword rules, 6 deliverable mappings, the
7 sample audit tasks, and the reviewer list in `exit_ramp_settings`.

One honest note: PRD.md's "Sample output" says 45.7%, but the PRD's own rule
applied to its own seed rows gives 64.3% (4 theater + 1 unclear + 2 real). The
app computes the score from the seed rows rather than hard-coding either
number, and the landing and sample pages show 64.3%.
