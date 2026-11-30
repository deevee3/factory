# 27 — HoldKeeper: agents that sit on hold for you

Naomi PRD: PRD.md. GitHub issue names this folder. The PRD's prototype sketch
was a single static page; the build in this folder is the real app the PRD asks
for — a Laravel 12 app built from the factory starter kit (`../starter-kit`),
with WorkOS sign-in, Stripe billing, a real database, and human-agent workflow.

HoldKeeper takes the call you do not want to make: you describe who to call and
what you want, an agent sits on the line, writes the transcript line by line,
and hands you the outcome, the receipt, and the next steps.

## What is built here

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | The offer, the plans ($5 per completed call, $19/mo for up to 3), and the three sample scenarios read from `hold_agent_scenarios` |
| Help | `/help` | How a call runs, what is out of scope (no dialing, no IVR navigation, no voice), pricing, support |
| Sign in | `/login`, `/auth/start`, `/authenticate`, `POST /logout` | WorkOS AuthKit through the shared Albert Pass application — no local password |
| Dashboard | `/dashboard` | Credits, plan status, my tasks with status and expected hold, paid tasks with outcomes, subscription status |
| Task composer | `/tasks/create`, `POST /tasks` | Who to call, what you want, category, provider, phone number, constraints |
| Task detail | `/tasks/{task}` | Status, expected hold from the matched scenario, transcript, rule alerts, attachments, approve/reject an offer, retry a failed call |
| Task edit | `/tasks/{task}/edit`, `PUT /tasks/{task}` | Owner edits the brief before the agent starts |
| Submit | `POST /tasks/{task}/submit` | Spends one credit, assigns a ready agent, moves the task to `queued`; without a credit it sends the user to billing |
| Outcomes | `/outcomes` | Completed calls with outcome, receipt links, and next steps |
| Attachments | `/attachments`, `POST /attachments`, `GET /attachments/{document}`, `DELETE /attachments/{document}` | Receipts, bills and confirmations (PDF/PNG/JPG/TXT) stored on the private disk, never served from `public/` |
| Agent desk | `/agent-desk` | The queue an agent sees, tasks claimed, tasks needing user input |
| Agent workbench | `/agent-desk/{task}` | Log transcript lines, set status, flag "needs user", record the outcome, upload the receipt, mark a call uncallable |
| Rule editor | `/rules`, `POST /rules`, `PUT /rules/{rule}`, `DELETE /rules/{rule}`, `PUT /scenarios/{scenario}` | Admin-only: keywords, expected hold, outcome, what the user must do, alert rule |
| Billing | `/billing` | Both plans, Stripe Checkout, cancel at period end, billing portal, invoice history; stays honest when keys are placeholders |
| Settings | `/settings`, `PUT /settings`, `POST /settings/{user}/role` | WorkOS identity, notification preferences, role (agent/user/admin) — role changes are admin-only |

The agent desk and the rule editor are gated by `EnsureRole` (`role:agent,admin`
and `role:admin`); a user without the role is sent back to the dashboard with a
message naming what is missing.

## Data model

Everything lives in `hold_agent_*` tables, namespaced by `DB_SCHEMA` in the
shared Postgres so apps never collide:

| Table | Holds |
|---|---|
| `hold_agent_users` | WorkOS identity, role, plan status, credits, notification preferences, Cashier columns |
| `hold_agent_tasks` | The call brief, status (`draft`, `queued`, `in_progress`, `needs_user`, `completed`, `failed`), assigned agent |
| `hold_agent_transcripts` | One row per line the agent heard, with a timestamp |
| `hold_agent_scenarios` | Scenario, keywords, expected hold seconds, expected outcome |
| `hold_agent_rules` | Keyword, scenario, hold seconds, outcome, what the user must do, alert rule |
| `hold_agent_payments` | Every Stripe charge/subscription event; `stripe_payment_id` is unique so a replayed webhook cannot grant credits twice |
| `hold_agent_documents` | Pointer to a receipt on the private disk |
| `hold_agent_events` | Audit trail: submits, assignments, uploads, decisions, refunds, outcomes |

Seed data ships in the migrations (the PRD's three scenarios and four rules), so
`php artisan migrate` alone gives the app a working rule set on day one.

## Credits and the task lifecycle

- Submitting a task spends one credit and assigns a ready agent. A task with no
  phone number can never be queued.
- A completed call produces an outcome and closes the task; a call the agent
  marks uncallable returns the credit and logs the refund.
- Rule keywords found in the transcript surface as alerts on the task page, and
  `approve_reject` rules set the flag the approve/reject buttons clear.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=false → local SQLite
php artisan factory:db-status
php artisan serve
```

`php artisan route:list` shows 44 app routes plus Cashier's
`stripe/webhook` and `stripe/payment/{id}`.

## Auth and billing

Sign-in uses the shared Albert Pass WorkOS application (`WORKOS_CLIENT_ID`,
`WORKOS_API_KEY`, `WORKOS_REDIRECT_URL`) — one WorkOS
app for the whole factory, with this app registering only its own redirect URL
(`http://localhost:8000/authenticate`). If those are still placeholders,
`/auth/start` returns to the sign-in page naming the exact missing variables
instead of sending the user to WorkOS.

Stripe is per-app: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`,
`STRIPE_PRICE_PAY_PER_CALL` and `STRIPE_PRICE_MONTHLY`. Subscribe starts Stripe
Checkout and records a `pending` payment; the Cashier webhook
(`POST /stripe/webhook`, handled through the `WebhookReceived` event in
`AppServiceProvider`) grants the credits, records the plan, and ignores
replays. Placeholder keys keep checkout off and the billing page says so rather
than failing.

Placeholders only — no real keys, secrets or tokens are committed.

## Tests

```bash
php artisan test
```

79 tests cover the landing page and its scenario/pricing data, the dashboard
(credits, the user's own tasks, and that another user's tasks never appear), the
guest → sign-in redirect and the WorkOS not-configured failure path, task create/submit/
edit/resolve/retry and the credit spent, scenario-matched expected hold times,
rule alerts and the alert rules the admin edits, agent desk access and claiming,
transcript → outcome → inbox, uncallable calls returning the credit, attachment
MIME/extension validation and private-disk storage, owner/agent download
permission, notification preferences, admin-only role changes, and the Stripe
subscribe → webhook → credit-grant → replay → cancel lifecycle.
