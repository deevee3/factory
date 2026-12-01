# OwnPath (#41)

Turn one recurring expense into something you actually own. Marcus pays
$1,200 rent, a $450 car lease, $30 of software and $15 of streaming. OwnPath
matches each expense against the asset keyword rules, estimates how much of it
could become his within 12 months, generates a checklist, and tracks the
monthly progress reviews. The $29 Ownership Plan unlocks the full checklist and
the monthly review template.

Built from the factory Laravel starter kit (`starter-kit/`): WorkOS AuthKit
sign-in through the shared **Albert Pass** application, Stripe Cashier billing,
and the shared iMac-hosted Postgres namespaced by app schema.

## Pages

| Route | Page |
|---|---|
| `/` | Landing: brand, ownership calculator (works without an account), seed examples |
| `/login`, `/auth/start`, `/authenticate` | Sign in through Albert Pass WorkOS |
| `/dashboard` | Ownership score, progress bar, active expenses, next action, latest review, plan status |
| `/expenses` | Add, edit, delete (soft) recurring expenses |
| `/plans`, `/plans/{plan}` | Generate a 12-month ownership plan and its checklist |
| `/plans/{plan}/progress` | Monthly progress reviews with a score snapshot |
| `/settings` | Account details, connected expenses, billing status |
| `/billing` | Free vs $29 Ownership Plan, Stripe checkout, retry after a failed payment |

## Rules (from the PRD)

- Keyword map: rent/apartment/lease 10%, car/vehicle 15%, software/subscription/SaaS 20%, streaming/media/music 5%, equipment/tool/rental 25%, default 10%.
- `estimated_equity = monthly_cost × 12 × equity_share` — an estimate, not a guarantee.
- `ownership_score = min(100, months_of_ownership × 5 + converted_equity_share × 100)`;
  for the 12-month estimate, months = 12 and converted share = equity_share. As checklist
  steps are completed, months and converted share grow with the completed steps.
- Each keyword ships a seed checklist (4 steps, 2 for the default rule).

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed        # seed data ships on day one
php artisan factory:db-status
php artisan serve
```

Open `http://localhost:8000`. The landing page and calculator work without any
credentials; sign-in and checkout need the values below.

## Configuration (all env-driven, nothing hard-coded)

| Variable | Meaning |
|---|---|
| `APP_URL` | Where the app is served (production: `https://ownpath.glenride.local`) |
| `SHARED_DB_ENABLED` | `true` → shared iMac Postgres; `false` → local SQLite. Disconnecting never loses the app |
| `DATABASE_URL` | Optional full DSN for the shared database |
| `DB_SCHEMA` | This app's namespace in the shared database: `ownpath` |
| `WORKOS_CLIENT_ID` / `WORKOS_API_KEY` | The shared Albert Pass application (no per-app WorkOS app) |
| `WORKOS_REDIRECT_URL` | This app's own callback: `${APP_URL}/authenticate` |
| `STRIPE_KEY` / `STRIPE_SECRET` / `STRIPE_WEBHOOK_SECRET` | This app's own Stripe keys |
| `STRIPE_PRICE_OWNERSHIP_PLAN` | Stripe Price ID for the $29 Ownership Plan |
| `OWNERSHIP_PLAN_AMOUNT` | Plan price in cents (2900) |
| `APP_NAME`, `APP_TAGLINE`, `APP_LOGO`, `THEME_*` | OwnPath branding (Rust `#C34A36`, Slate `#2F3B45`, Paper `#F6F4EF`, Moss `#4F7A5E`; Sora + IBM Plex Mono) |

Placeholders in `.env.example` are not credentials: with them in place the app
says so plainly instead of pretending checkout or sign-in works.

## Data model

`users` (with `workos_id` and `paid_access`) plus `ownpath_expenses`,
`ownpath_plans`, `ownpath_plan_actions`, `ownpath_progress_reviews`,
`ownpath_keyword_rules`, `ownpath_sample_expenses` — all inside the `ownpath`
schema of the shared Postgres (see `database/migrations/`).

## Tests

```bash
php artisan test
```

17 feature tests cover the PRD flows: guest calculator, guest redirects,
Albert Pass sign-in (and its failure message), keyword rules against the PRD
table, expense add/edit/soft-delete, plan generation, checklist gating for
free vs paid users, monthly reviews with a score snapshot, the Stripe webhook
granting `paid_access`, a failed payment leaving free features, and every PRD
page resolving to a route.

## Not in scope

No real financial transactions, brokerage integration, legal contracts, credit
scoring, AI recommendations, or native mobile app.
