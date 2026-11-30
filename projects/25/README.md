# 25 — Housing and a stable home base

Naomi PRD: PRD.md. GitHub issue names this folder. The PRD's original prototype sketch was a single static page; the build in this folder replaces it with the real app the PRD asks for.

## What is built here

**Hearthline** — "One small anchor that makes a life feel settled." A Laravel 12
app built from the factory starter kit (`../starter-kit`), not a static page. A
housing org signs in through the shared Albert Pass WorkOS application, invites
clients, and pays for the Org License through Stripe Cashier.

The core loop is the PRD's three steps, stored in the shared database:

1. Capture the housing reality — `home_anchor_clients` holds where the client
   lives now, what feels unstable, and the stability they want.
2. Choose one anchor — `home_anchor_anchors` holds the anchor text and keyword.
3. Take the next action — the stored rule table in `home_anchor_rules` generates
   the next action in `home_anchor_actions`, and completing it writes a row in
   `home_anchor_completion_events` (completion is an event, never a flag on the
   anchor).

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Hearthline brand, the sample anchor from `home_anchor_seed_data`, the rule table, and the Pilot Org / Org License pricing |
| Sign in | `/login`, `/auth/start`, `/authenticate` | WorkOS AuthKit sign-in through the shared Albert Pass application; no local passwords |
| Client invite | `/invite/{token}` | The sign-in link staff send; expires after 7 days and names the repair when it is expired |
| Org dashboard | `/dashboard` | Client count, completed anchors, next actions, published resources, pilot limit status. A signed-in client is sent to their own home page |
| Client list | `/clients` | Staff create clients, filter by completion status, and open a client's workspace |
| Client home | `/clients/{id}` | Housing situation, instability notes, desired stability, current anchor, next action, completion status, org resources |
| Anchor workspace | `/clients/{id}/anchor` | Save an anchor and keyword; the rule table generates the next action and the previous active anchor is archived |
| Anchor history | `/clients/{id}/history` | Every anchor, action, and completion event, oldest first |
| Org resources | `/resources` | Staff add, edit, and publish resources; the referral path appears only for a paid org |
| Staff report | `/report`, `/report/export`, `/report/generate`, `/report/{id}/csv` | Filter clients by completion status, export CSV, generate the pilot report — all read from shared database rows |
| Org profile | `/org` | Contact details and the pilot client limit |
| Settings | `/settings` | Org admin edits org name, contact email, branding theme values, and staff/client roles |
| Account | `/account` | A user updates their own name, email, and notification preferences |
| Billing | `/billing` | Pilot Org ($0, 20 clients) and Org License ($1,000 one-time) checkout, license status, payment history, retry |
| Help | `/help` | The anchor method, the rule table, and the privacy expectations |

Seed data ships in the migrations, so `php artisan migrate` alone gives the app a
working portal on day one: Cincinnati Housing Coalition, its 20-client pilot
limit, the five PRD rules plus the default rule, the sample anchor
"Friday 7pm kitchen reset" / "Put one box of kitchen supplies in a labeled bin",
and the default org resource set.

## Access and limits

- Role checks run in the controller before any data is rendered: staff see only
  their own org's clients, and clients see only their own record.
- Pilot Org client limits are enforced by server-side queries — creating a 21st
  client in a pilot org is refused with the repair named (buy the Org License),
  not just hidden in the UI.
- CSV export and the pilot report template are checked server-side before
  anything is generated.
- Deactivating a client closes their sign-in but keeps their anchor history for
  staff.
- Stripe checkout is refused with a clear message until the env keys are real,
  so a misconfigured app never pretends a payment happened.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=false → local SQLite
php artisan serve
php artisan test
```

`php artisan factory:db-status` prints whether the app is connected to the shared
database, which connection it is using, and whether the app's tables exist.

## Shared database

The app runs against the shared iMac Postgres when `SHARED_DB_ENABLED=true`, with
every table namespaced through `DB_SCHEMA=home_anchor` (`home_anchor_orgs`,
`home_anchor_users`, `home_anchor_clients`, `home_anchor_anchors`,
`home_anchor_actions`, `home_anchor_completion_events`, `home_anchor_rules`,
`home_anchor_seed_data`, `home_anchor_org_resources`, `home_anchor_invites`,
`home_anchor_reports`, `home_anchor_billing_events`, `home_anchor_theme_settings`,
`home_anchor_pilot_limits`). Apps sharing one database never collide.

Set `SHARED_DB_ENABLED=false` to work offline against SQLite; the app code does
not change.

## Branding

Hearthline's identity is env-driven, never hard-coded: Warm Brick `#B35A34`,
Slate `#2E3A44`, Ochre `#E4B363`, Cream `#F4F1E8`, Fraunces for headings and
Inter for UI text, in `.env.example` and `config/theme.php`, with the logo at
`public/images/logo.svg`. A paid org's own values from `home_anchor_theme_settings`
override the defaults, which is what the Settings page saves.

WorkOS and Stripe settings are read from the environment too: the shared Albert
Pass WorkOS application (`WORKOS_CLIENT_ID`, `WORKOS_API_KEY`, with only this app's
`WORKOS_REDIRECT_URL` registered under it) and this app's own Stripe products
(`STRIPE_PRICE_PILOT_ORG`, `STRIPE_PRICE_ORG_LICENSE`). `.env.example` holds
placeholders only — no real credential is in this repository.
