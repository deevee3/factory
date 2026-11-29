# 12 — Spend controls for agents

Naomi PRD: PRD.md. GitHub issue names this folder. The PRD's prototype sketch
was a single static page; this folder is the real Laravel 12 app the PRD asks
for, built from the factory starter kit (`../starter-kit`) with WorkOS AuthKit
sign-in, Stripe Cashier billing, the shared iMac Postgres connection, and
SpendGate's own branding.

## What is built here

Every request is scored by `app/Services/RuleEngine.php` against the team's
rules, then `app/Services/SpendRequestService.php` writes the decision, the
receipt, the budget draw-down, the fraud flag, and the audit row. The score
stacks, exactly as the PRD's table says: amount over remaining budget +100
(deny), amount over daily limit +60 (approve up to the card's max amount),
denied merchant category +80, fraud keyword +40, amount over half the card's
monthly budget +20, allowed category and within budget 0. Score >= 80 denies.

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Public pitch, the three PRD sample decisions, the plan table, the CTA |
| Sample rules | `/sample-rules` | Public read-only copy of the default rule set and the scoring table |
| Sign in | `/login`, `/auth/start`, `/authenticate`, `POST /logout` | WorkOS AuthKit through the shared Albert Pass application |
| Dashboard | `/dashboard` | Team spend this month, remaining budget, recent decisions, flags, plan usage |
| Spend request | `/requests/create`, `POST /requests` | Card id, amount, merchant, category → decision, receipt, budget update |
| Transactions | `/transactions`, `/transactions/{id}` | Filter by status, merchant, category, date; receipt detail |
| CSV export | `/transactions/export` | The filtered transactions as CSV |
| Fraud flags | `/flags`, `/flags/{id}/review`, `POST /flags/{id}/note` | Review state, reviewer note |
| Flag export | `/flags/export` | Flags as CSV |
| Rules | `/rules` and `POST/PUT/DELETE /rules{,/{id}}` | Create, toggle, edit, delete rules; add keywords and denied categories |
| API keys | `/api-keys`, `POST /api-keys`, `POST /api-keys/{key}/revoke` | Hashed keys with monthly request limits and expiry |
| Spend API | `POST /api/spend-requests` | Same engine and service, called with an API key |
| Audit trail | `/audit/export` | Every rule fire, decision, config change and billing change as CSV |
| Billing | `/billing`, `POST /billing/subscribe`, `POST /billing/portal`, `POST /billing/cancel`, `POST /stripe/webhook` | Starter $99 / Growth $299 / Enterprise $499, Stripe Checkout and portal |
| Settings | `/settings`, `POST /settings/team`, `POST /settings/cards`, `POST /settings/cards/{id}` | Team name, card id, monthly budget, max amount, daily limit |

Signing in creates the team, its default rules, keywords, categories, and the
`AGENT-001` card. The seed migration ships the PRD's sample team and the three
sample requests (GitHub Copilot approve, AWS limit, GiftCardShop deny + flag).

## Running it

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # or SHARED_DB_ENABLED=false for local SQLite
php artisan serve
php artisan factory:db-status  # connected/disconnected and schema
```

Nothing is hard-coded: the app URL, WorkOS credentials, Stripe keys and price
IDs, the shared Postgres host, and the app's DB schema all come from `.env`.
`.env.example` holds only placeholders — never commit a filled-in `.env`.

Failure paths the app reports instead of crashing:

- No WorkOS credentials → `/auth/start` returns to `/login` with "WorkOS sign-in
  is not configured for SpendGate yet. Copy .env.example to .env and set
  WORKOS_CLIENT_ID ... and WORKOS_API_KEY ...".
- A failed code exchange at `/authenticate` → back to `/login` with "WorkOS
  sign-in failed: ... Check WORKOS_CLIENT_ID and WORKOS_API_KEY in .env, then
  sign in again."
- No Stripe keys → `/billing` shows "Billing isn't set up yet: set STRIPE_KEY,
  STRIPE_SECRET, and the STRIPE_PRICE_* values in .env", and subscribe posts
  report the same instead of pretending a payment happened.
- Free plan past 10 requests in a month → the request is refused with "The Free
  plan allows 10 spend requests per month. Upgrade to submit more." and the page
  links to `/billing`. A paid team over its plan spend limit gets "Over the plan
  spend limit: $10,000 per month for the Starter plan. Upgrade the plan to spend
  more." with the same upgrade link.

## Verification

```bash
php artisan test                                  # 56 tests, PRD samples included
php artisan route:list                            # every PRD page resolves
php artisan migrate                               # all 10 migrations run
php artisan serve                                 # / is 200; /dashboard and /billing
                                                # redirect guests to /login
php -l <file>                                     # every PHP file parses
```
