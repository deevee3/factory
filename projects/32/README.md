# SignalTeardown — trigger-based cold outreach (factory app #32)

Maya adds a target URL, the app runs stored rules against it over HTTP, writes
the evidence, generates a teardown, and queues a short outreach message she can
send or mark sent. Sign-in is WorkOS AuthKit through the shared Albert Pass
application; billing is Stripe Cashier with this app's own Pilot price.

Spec: [PRD.md](PRD.md).

## Run it

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed          # the PRD rules + the Acme Checkout Co. sample data
php artisan serve
```

Open `http://localhost:8000`. The landing page renders without any
credentials; sign-in and billing need real WorkOS/Stripe values (see below).

For a quick offline run, keep `SHARED_DB_ENABLED=false` in `.env`: the app
uses `database/database.sqlite` and everything else works the same.

## Pages

| Route | Page | What it does |
|---|---|---|
| `/` | Landing | Overview, sample teardown, the three trigger rules, pricing, WorkOS sign-in button. |
| `/login`, `/auth/start`, `/authenticate` | Sign-in | Shared Albert Pass WorkOS AuthKit; this app registers only its own `WORKOS_REDIRECT_URL`. |
| `/dashboard` | Dashboard | Active targets, latest teardowns, outreach queue, plan, `Run checks`. |
| `/rules` | Trigger rules | Toggle a rule, change severity, save to the database. |
| `/targets` | Target URLs | Save company/URL/recipient/trigger; `Run check` fetches the URL and applies the rule. |
| `/teardowns` | Teardowns | Generate a teardown from the latest check; copy the message. |
| `/outreach` | Outreach queue | Draft/Queued/Sent, `Send via SMTP`, `Mark sent`, `Export CSV`. |
| `/settings` | Settings | WorkOS profile, plan, SMTP status, shared-database status, `Test database connection`. |
| `/billing` | Billing | Free and Pilot cards, Subscribe, Cancel, billing portal, invoice history. |

`php artisan route:list` shows all of these plus Cashier's
`POST /stripe/webhook` and `GET /stripe/payment/{id}`.

## The loop

1. **Rules** live in `app32_rules` (seeded by `TriggerRuleSeeder`): broken
   checkout page (8), missing mobile CTA (6), broken link (5), each with its
   keyword map.
2. **A check** (`App\Services\TriggerCheck`) fetches the target with Laravel's
   HTTP client, records status and evidence text in `app32_checks`, and sets
   `app32_targets.status`. `missing_mobile_cta` is a manual rule: the evidence
   Maya types is stored instead of a fetch.
3. **A teardown** (`App\Services\TeardownGenerator`) is built from the latest
   triggered check and queues a message in `app32_messages`.
4. **Sending** (`App\Services\OutreachMailer`) only goes out when `SMTP_HOST`,
   `SMTP_USERNAME` and `SMTP_PASSWORD` are real. Otherwise the message stays
   `Queued` and the page says so — sending never fails silently, and `Mark
   sent` records the manual send in `app32_outreach_events`.
5. **Scheduling**: `routes/console.php` runs `php artisan app32:run-checks`
   every 15 minutes for active targets. Free accounts run checks manually.

Tables: `app32_users`, `app32_rules`, `app32_targets`, `app32_checks`,
`app32_teardowns`, `app32_messages`, `app32_outreach_events`,
`app32_plan_states` — all namespaced by the `app32_` prefix inside the shared
schema (`DB_SCHEMA=signal_teardown`).

## Plan gating

Paid access is read from `app32_plan_states`, never from the Stripe response
alone. Free: one manual target, drafts, manual checks. Pilot ($49/mo):
unlimited targets, scheduled checks, teardown generation, SMTP send, CSV
export. Cashier's `WebhookReceived` event mirrors
`customer.subscription.created/updated/deleted` into `app32_plan_states`
(`active` → Pilot, `past_due` → Free/failed, `deleted` → Free/cancelled), so
the plan flips back to Free when the subscription lapses.

## Configuration

Everything comes from `.env` — no hard-coded URLs, hosts or keys.

| Group | Variables |
|---|---|
| App | `APP_NAME`, `APP_TAGLINE`, `APP_URL`, `APP_KEY`, `APP_SLUG` |
| Shared database | `SHARED_DB_ENABLED`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SCHEMA`, `SQLITE_DB` |
| WorkOS (shared Albert Pass app) | `WORKOS_CLIENT_ID`, `WORKOS_API_KEY`, `WORKOS_REDIRECT_URL` |
| Stripe (per app) | `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_PRICE_PILOT` |
| Outreach SMTP | `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_FROM` |
| Branding | `THEME_PRIMARY`, `THEME_ACCENT`, `THEME_BACKGROUND`, `THEME_SURFACE`, `THEME_TEXT`, `THEME_MUTED`, `THEME_ALERT`, `THEME_FONT_SANS`, `THEME_FONT_DISPLAY`, `THEME_FONT_MONO`, `APP_LOGO` |

Placeholders are detected, not ignored: with placeholder WorkOS keys the app
says what to set instead of erroring; with placeholder Stripe keys checkout
stays off; with placeholder SMTP the message is queued and marked as such.

`php artisan factory:db-status` reports connected/disconnected, the schema, and
whether the database is reachable.

## Tests

```bash
php artisan test
```

65 tests / 284 assertions: the rule engine (fires, does not fire, inactive
rule, unreachable URL), auth guard paths, plan gates for every paid feature,
teardown generation, the outreach queue including the SMTP bypass and CSV
export, the webhook endpoint's signature check and the webhook → `app32_plan_states`
mirror, and the scheduled command.

## Verified / not verified

Verified live on the build machine: guest pages and redirects, the plan gates
and their messages, a real HTTP trigger check against a local fixture page
(positive, negative, 404 and unreachable-host cases), teardown + queue
round-trip, CSV export, rule edits, the scheduled command, and every failure
message above.

Not verified here (no real credentials exist in this environment): a live
WorkOS sign-in round-trip, a real Stripe subscription and webhook delivery,
and the shared iMac Postgres — the code paths are written against the
installed SDKs and exercised on the SQLite path.
