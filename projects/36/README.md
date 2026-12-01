# Second Act Engine

Helps adults aged 45-70 design a second act after 65: a path (part-time work,
micro-business, or community role), a 30-day starter checklist, an income
experiment review, and a monthly check-in. Built from the factory Laravel
starter kit on the WorkOS + Stripe + shared-iMac-database rails.

Every income figure the app produces is an **estimate**, never investment,
legal, or medical advice.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate          # seeds the rules, keywords, formulas, and samples
php artisan factory:db-status
php artisan serve
```

Open `http://localhost:8000`. The landing page works with no credentials.

## Pages

| Route | Page | Who |
|---|---|---|
| `/` | Landing: how it works, sample plan, the three paths and their rules, plans | public |
| `/login`, `/auth/start`, `/auth/callback/second-act`, `/logout` | WorkOS AuthKit sign-in (shared Albert Pass app) | public |
| `/dashboard` | Assessment summary, checklist progress, plan status | signed in |
| `/assessments/new`, `/assessments` | The 10-question assessment and its history | signed in |
| `/assessments/{id}/export` | Assessment, path, checklist, and progress as JSON | signed in |
| `/plan`, `/plan/{assessment}` | Matched rule, income math, checklist link; scoring detail is paid | signed in |
| `/checklist`, `/checklist/items/{item}` | 30 dated items, complete/reopen, notes | signed in |
| `/reviews` | Submit the first income experiment for human review (paid) | signed in |
| `/check-ins` | Monthly progress summary and next action (monthly plan) | signed in |
| `/settings` | WorkOS profile, plan access, JSON export, database status | signed in |
| `/billing`, `/billing/subscribe`, `/billing/portal`, `/billing/cancel`, `/checkout/success`, `/checkout/cancel` | Free / $99 one-time / $29 per month | signed in |
| `/webhooks/stripe/second-act` | Stripe webhook (POST) | Stripe |
| `/admin/review-queue`, `/admin/reviews/{id}/note`, `/admin/reviews/{id}/complete` | Review queue | staff allowlist |

## How the rule engine works

`app/Services/RuleEngine.php` reads `second_act_rules` in priority order,
takes the first match, stores the matched rule label on the assessment, scores
keyword contributions from `second_act_keywords` for every path
(`second_act_path_scores`), and computes the monthly income estimate from the
formula stored in `second_act_income_estimates`. Nothing is hard-coded in the
controllers or templates.

## Sign-in (shared Albert Pass WorkOS)

All factory apps use the same WorkOS application; this app registers only its
own redirect URL:

```
WORKOS_CALLBACK_URL = APP_URL/auth/callback/second-act
```

Add that exact URL under **Redirects** in the Albert Pass WorkOS dashboard.
There are no local passwords — the local user is created or updated by
`workos_id`. If `WORKOS_CLIENT_ID` / `WORKOS_API_KEY` are still placeholders,
`/auth/start` returns to `/login` with the exact repair instruction instead of
an error page.

## Billing (Stripe)

- Full Plan: `$99` one-time Stripe Checkout (`STRIPE_PRICE_FULL_PLAN`).
- Monthly Check-in: `$29/mo` Cashier subscription (`STRIPE_PRICE_MONTHLY_CHECKIN`).
- Webhook: `POST /webhooks/stripe/second-act`, verified with
  `STRIPE_WEBHOOK_SECRET`, recorded in `second_act_stripe_events`, and applied
  to `second_act_plan_access`.
- A failed monthly payment sets `past_due` and keeps monthly features visible
  for `PLAN_GRACE_DAYS` (default 7). Cancelling the monthly plan leaves a
  previously bought full plan unlocked.

## Shared database

The app talks to the shared iMac Postgres and namespaces everything:

- `DB_SCHEMA=second_act` (set by `config/factory.php` and the starter-kit
  schema migration)
- every table is prefixed `second_act_`
- `SHARED_DB_ENABLED=false` switches the app to the local SQLite file — used by
  the test suite and for local runs without the iMac

## Tests

```bash
php artisan test
```

The suite (`tests/Feature`, `tests/Unit`) runs against SQLite with
`SHARED_DB_ENABLED=false` and covers the rule engine, assessment validation,
plan gating, checklist completion, the Stripe webhook signature and plan
access (including the grace period), the staff-only review queue, the monthly
check-in, and the guest redirect for every protected page.
