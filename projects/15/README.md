# 15 — Proactive background AI (Afterthought)

Naomi PRD: PRD.md. GitHub issue names this folder. The PRD's original prototype
sketch was a single static page; the build in this folder replaces it with the
real app the PRD asks for: a Laravel 12 app built from the factory starter kit
(`../starter-kit`) that watches the rows already in the database and surfaces
suggestions before you ask for them.

## What is built here

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Public page: the app's identity, the four rules, and a preview built from the seed rows in the database. No fake controls — the only action is sign-in |
| Sign in | `/login`, `/auth/start`, `/authenticate` | WorkOS AuthKit sign-in through the shared Albert Pass application |
| Dashboard | `/dashboard` | Today's suggestions (filterable by `?status=`), counts, and "Run the rules now" (`POST /dashboard/run-rules`) |
| Inbox | `/inbox`, `/inbox/import`, `/inbox/messages/{id}` | Unread messages, message detail with the rules that matched it, CSV/JSON import, status changes |
| Calendar | `/calendar`, `/calendar/import` | Upcoming events from ICS/CSV, snooze an event (creates a review task), add a reminder (creates a task) |
| Tasks | `/tasks`, `POST /tasks`, `/tasks/{id}/complete`, `/tasks/{id}/snooze` | Open/overdue tasks, manual add, complete, snooze |
| Suggestions | `/suggestions`, `/suggestions/{id}` | Full suggestion list and edit page: accept, edit, ignore, snooze |
| Rules | `/rules`, `PUT /rules/{id}`, `/rules/{id}/toggle` | Edit a rule's name, score, keywords, within-hours window and suggested action; toggle it off (re-runs on save) |
| Imports | `/imports`, `POST /imports`, `/imports/{id}/retry`, `/imports/sample/{source}` | Import inbox/calendar/task files, retry a failed import, download a sample CSV of stored rows |
| Reminders | `/reminders`, `/reminders/{id}/snooze`, `/complete`, `DELETE` | Reminders created from accepted suggestions and calendar events; overdue ones are surfaced |
| Activity | `/activity`, `/activity/export` | The audit trail of everything the assistant and the user did; CSV export is Pro |
| Reports | `/reports`, `/reports/download` | Totals and per-rule effectiveness computed from the stored rows, month filter `?month=YYYY-MM`; CSV download is Pro |
| Settings | `/settings`, `POST /settings/reset-demo` | Timezone, notification preferences, import limit (plan-derived), source names, reset demo data |
| Billing | `/billing`, `/billing/subscribe`, `/billing/portal`, `/billing/cancel` | Free vs Pro $20/mo, Stripe Checkout, billing portal, cancel at period end |

Cashier's own `POST /stripe/webhook` is registered by the package.

## How the background AI works

Nothing needs a prompt. `App\Services\RuleEngine` reads the stored rows — unread
inbox messages, upcoming calendar events, open tasks — and matches them against
the rule keyword maps (`any_of`, `all_of`, `sources`, `within_hours`). Each match
becomes a suggestion, each run is written to `afterthought_rule_runs`, and a
rule + body pair is never suggested twice.

The PRD's four rules ship in the seed migration: Invoice overdue (3), Meeting
within 2 hours (2), Reply requested (1), Newsletter (0), each with the keyword
map and the `status_after_accept` the accept action writes.

Accepting a suggestion writes the action log, and for Pro users also creates a
reminder (`afterthought_reminders`). The scheduler then runs
`php artisan afterthought:run-rules` every `RULE_SCHEDULE_MINUTES` minutes
(hourly by default): it re-runs the rules for Pro users, creates reminders for
accepted suggestions, and marks due reminders overdue. Free users are skipped by
the scheduled run and run the rules from the dashboard instead.

## Seed data

`php artisan migrate` alone gives a working app: the seed migration writes the
four rules, three meetings, four emails, three tasks, and the source records.
Every signed-in user gets their own copy of those rows on first sign-in
(`DemoData::seed`), and **Settings → Reset demo data** restores them. The
landing page preview reads the same rows from the database.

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
exist. `php artisan schedule:list` shows the background rule job.

## Shared database, app-owned namespace

The app runs against the shared iMac Postgres when `SHARED_DB_ENABLED=true`,
with `DB_SCHEMA=afterthought` as the search path and every table prefixed
`afterthought_` (`afterthought_users`, `afterthought_profiles`,
`afterthought_sources`, `afterthought_calendar_events`,
`afterthought_inbox_messages`, `afterthought_tasks`, `afterthought_rules`,
`afterthought_rule_runs`, `afterthought_suggestions`, `afterthought_actions`,
`afterthought_reminders`, `afterthought_imports`, `afterthought_exports`,
`afterthought_billing_subscriptions`). Apps sharing one database never collide.

Set `SHARED_DB_ENABLED=false` to work offline against SQLite (`SQLITE_DB`); the
app code does not change. No database host, URL, or schema name is hard-coded —
they all come from env.

## Auth and billing

Sign-in is WorkOS AuthKit using the shared Albert Pass client id and API key —
one WorkOS application for the whole factory, with Afterthought registering only
its own redirect URL. There is no local password and no per-app WorkOS
application. If `WORKOS_CLIENT_ID` still holds a placeholder, `/auth/start`
returns to the sign-in page naming the exact missing variables instead of
sending the user to WorkOS.

Stripe is per-app: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` and
`STRIPE_PRICE_PRO` are Afterthought's own product and price. Subscribe opens
Stripe Checkout; Cashier's webhook mirrors the subscription into
`afterthought_billing_subscriptions` and sets `afterthought_profiles.plan` and
`import_limit` — the single source of truth for plan limits:

| Plan | Imports | Scheduled rule runs | Exports | Reminders |
|---|---|---|---|---|
| Free | 1 | no (manual run from the dashboard) | no | no |
| Pro ($20/mo) | unlimited | yes, every `RULE_SCHEDULE_MINUTES` | yes (activity CSV, report CSV) | yes, for accepted suggestions |

Placeholder values keep checkout off and the billing page says so instead of
failing. Placeholders only — no real keys, secrets or tokens are committed.

## Tests

```bash
php artisan test
```

Covers the landing preview and the guest → sign-in redirect, the WorkOS
placeholder failure path, CSV/JSON/ICS imports (including a bad-column import
and its retry) and the Free/Pro import quota, the rule engine reading stored
rows and the scheduled `afterthought:run-rules` run, accept/edit/ignore/snooze
and the action log, reminder snooze/complete/delete, settings and demo reset,
report totals and month filter, the Stripe subscribe rejection and the
subscribe → webhook → cancel plan change, and the Pro-only exports.
