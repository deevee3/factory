# 40 — Keeping marriages alive (Tether)

Naomi PRD: PRD.md. GitHub issue names this folder. The app is a real Laravel
12 build from the factory starter kit (`../starter-kit`), not a static page.

**Tether** is a non-clinical couple check-in tool: each partner submits a
daily check-in, stored rules turn the pattern into one suggested action, and
the app generates a weekly summary and a paid, human-reviewed monthly summary.
It is a check-in tool, not therapy — no diagnosis, no therapist matching, no
chatbot, no gamification (PRD "Guardrails").

## What is built here

Every page in the PRD's "App pages" table is a real route backed by stored
data.

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Product, pricing (Free / Pilot $15/mo), "Sign in with Albert Pass" |
| Sign in | `/login`, `/auth/start`, `/authenticate` | WorkOS AuthKit sign-in through the shared Albert Pass application; creates/updates the app user |
| Dashboard | `/dashboard` | Couple profile, today's check-in status, relationship score, latest suggested action, links to every other page |
| Couple profile | `/couple` | Partner A/B names, timezone, reminder time — saved to `tether_couples` |
| Daily check-in | `/check-in` | Partner, mood 1–5, stress 1–5, concern, need, optional conflict text; Submit stores the row, runs the rules and creates an action |
| Conflict mode | `/conflict` | Issue text, what each partner needs, one next step; Submit scores the stored keyword map and fills the conflict template |
| Suggested action | `/actions/{id}` | Action type, text, due date; "Complete action" sets status and completion time, "Add reflection" saves `tether_actions.reflection` |
| Weekly summary | `/summary/weekly` | Relationship, stress, mood and conflict scores, rule hits, plain-text summary, Copy summary |
| Monthly summary | `/summary/monthly` | Last paid monthly summary, review status, reviewer notes, Copy summary (Pilot only) |
| Settings | `/settings` | WorkOS email, plan, subscription status, export and sign-out |
| Billing | `/billing` | Free vs Pilot $15/mo, Stripe checkout, subscription state, cancel |
| Admin review | `/admin/reviews` | Den staff edit the monthly summary, mark it reviewed (403 for everyone else) |
| Export | `/export`, `/export/csv` | CSV of check-ins, actions and summaries (Pilot only) |

`php artisan route:list` shows all of these plus Cashier's
`POST /stripe/webhook` and `GET /stripe/payment/{id}`.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=false → local SQLite
php artisan db:seed           # rules, keyword map, pilot couple's 3 check-ins
php artisan serve
```

`php artisan factory:db-status` prints whether the app is connected to the
shared database, which connection it is using, and whether the app's tables
exist.

## Data model

All tables are namespaced `tether_` and live in this app's own schema
(`DB_SCHEMA=tether`) inside the shared iMac-hosted Postgres:

`tether_rules`, `tether_keywords`, `tether_couples`, `tether_check_ins`,
`tether_conflicts`, `tether_actions`, `tether_summaries`,
`tether_seed_check_ins`.

Identity lives in the kit's `users` table (Cashier and Laravel auth require it)
with the PRD's `role`, `plan`, `subscription_status` and `subscription_expires_at`
columns added; `workos_id` is the PRD's `workos_user_id` and `stripe_id` is the
PRD's `stripe_customer_id`.

Set `SHARED_DB_ENABLED=false` to work offline on SQLite — same code, same
migrations. If the database is unreachable the pages still render and say
"database connection unavailable" with the repair command.

## Auth and billing

Sign-in is WorkOS AuthKit through the **one shared Albert Pass application**:
no per-app WorkOS app, client ID or API key. This app registers only its own
`WORKOS_CALLBACK_URL` under Albert Pass.

Stripe is per-app: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` and
`STRIPE_PRICE_PILOT` are Tether's own values. Cashier handles the webhook, and
`AppServiceProvider` listens on Cashier's `WebhookReceived` event to sync
`plan`, `subscription_status` and `subscription_expires_at` for
`checkout.session.completed`, `customer.subscription.created/updated/deleted`
and `invoice.payment_failed`. While the Stripe values are still placeholders,
the billing page says so and checkout stays off instead of failing.

Every secret in `.env.example` is a placeholder. No real key, secret or token
is committed anywhere.

## Rules and scores (PRD "Rules and seed data")

`php artisan db:seed` inserts the five PRD rules (stress streak A, stress
streak B, both low mood, conflict keyword, "need" contains help/time) and the
keyword map (never, always, blame, ignored, unfair, shut out, resent).
`app/Services/RuleEngine.php` reads those rows from the database — the rules
are data, not hard-coded page logic — and computes:

- Stress score = 100 − average stress × 8
- Mood score = 100 − (5 − average mood) × 4
- Conflict keyword score = 100 − keyword hits × 5
- Relationship score = average of the three

The seeder also inserts the pilot couple's three day-one check-ins, so the
PRD week-one numbers are reproducible.

## Verification

Run inside this folder, each check with the real exit code:

```bash
composer install                                   # exit 0
find app bootstrap config database public resources routes tests -name '*.php' -exec php -l {} \;
php artisan route:list                             # every PRD page resolves
SHARED_DB_ENABLED=false php artisan migrate        # all tether_ tables created
SHARED_DB_ENABLED=false php artisan db:seed
php artisan test                                   # 39 tests, unit + feature
php artisan serve                                  # GET / → 200,
                                                   # GET /dashboard, /billing → 302 /login
```

Not verified here (needs real credentials, none exist in this repo): a live
WorkOS sign-in against Albert Pass, a real Stripe Checkout subscription, and
the shared Postgres path on the iMac.
