# 37 — Undo button for agents (UndoLedger)

Naomi PRD: [PRD.md](PRD.md). Built from the factory Laravel starter kit
(`starter-kit/`): WorkOS AuthKit sign-in, Stripe Cashier billing, the shared
iMac-hosted Postgres with every table namespaced `undo_ledger_`, and the
preproduction brand (UndoLedger, Ledger Ink / Caution Amber / Reversal Slate,
Inter + IBM Plex Mono) carried through `config/theme.php`.

The app records an agent action, executes it, undoes it when the shipped rule
allows, and blocks the undo when it cannot — with the reason written to the
audit trail.

## Pages and what they actually do

| Page | Route | Behavior |
|---|---|---|
| Landing | `/` | Explains the undo control, shows the three shipped rules, "Start sample action" sends guests to sign-in first |
| Sign-in | `/login`, `/auth/start`, `/authenticate` | Shared Albert Pass WorkOS callback creates/links the user and their team, then opens the dashboard |
| Dashboard | `/dashboard` | Pending, executed, undone and blocked actions for the current team |
| Action timeline | `/actions` | Server-side filters: status, reversibility, search |
| Action detail | `/actions/{id}` | Record, effect preview, undo rule + source, audit events, edit (proposed only), delete |
| Undo confirmation | `/actions/{id}/confirm` | Effect preview and undo reason before Execute/Undo is confirmed |
| Audit trail | `/audit` | Filter by team, date, status, reversibility, event; CSV export for paid teams |
| Team workspace | `/team` | Create team, add members, show the webhook URL built from `UNDO_LEDGER_URL` |
| Webhook settings | `/webhook` | Endpoint, generate/revoke token, recent submissions |
| Settings | `/settings` | Account name, team name, members, undo rule overrides, plan |
| Billing | `/billing` | Plan status, Stripe checkout for the $99/mo pilot, portal, cancel, plan history |

## Endpoints

| Route | Method | Auth | Effect |
|---|---|---|---|
| `/undo-ledger/actions` | POST | WorkOS session | creates an action |
| `/undo-ledger/actions/{id}/execute` | POST | WorkOS session | status → executed, effect stored |
| `/undo-ledger/actions/{id}/undo` | POST | WorkOS session | applies the rule, or records `action.undo_blocked` with the reason |
| `/undo-ledger/actions/{id}/delete` | DELETE | WorkOS session | removes the action and its audit events |
| `/undo-ledger/audit` | GET | WorkOS session | filtered audit trail |
| `/undo-ledger/audit/export` | GET | paid WorkOS session | CSV audit trail (403 on the free plan) |
| `/api/undo-ledger/actions` | POST | webhook token | agent intake for paid teams (`Authorization: Bearer <token>`), throttled |
| `/undo-ledger/settings` | GET/PUT | WorkOS session (owner for PUT) | team settings |
| `/settings/overrides` | POST/DELETE | team owner on a paid plan | add or remove an undo rule override |

Reversibility comes from `undo_ledger_action_rules`; a row in
`undo_ledger_rule_overrides` wins for that team's actions. An action type with
no rule is treated as irreversible and states why.

## Run it

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan factory:db-status
php artisan serve
```

With `SHARED_DB_ENABLED=false` the app runs disconnected on local SQLite; set
it to `true` to use the shared iMac Postgres (`UNDO_LEDGER_DB_*` or `DB_*`,
schema `DB_SCHEMA=undo_ledger`). `php artisan test` runs the feature and rule
tests.

## Environment

| Variable | Used for |
|---|---|
| `UNDO_LEDGER_URL` | app URL (no hard-coded URLs) |
| `UNDO_LEDGER_DB_HOST` / `UNDO_LEDGER_DB_NAME` / `UNDO_LEDGER_DB_USER` / `UNDO_LEDGER_DB_PASSWORD` | shared Postgres connection |
| `SHARED_DB_ENABLED`, `DB_SCHEMA` | connect to shared DB, per-app namespace |
| `WORKOS_CLIENT_ID`, `WORKOS_API_KEY`, `UNDO_LEDGER_WORKOS_CALLBACK_URL`, `WORKOS_REDIRECT_URL` | shared Albert Pass WorkOS app |
| `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_PRICE_PILOT` | this app's Stripe product and the $99/mo pilot price |

## Verified on the build machine

- `composer install`, `php -l` on every PHP file, `php artisan route:list`,
  `php artisan migrate:fresh --seed`, `php artisan test` (42 tests, 240
  assertions) all pass on SQLite in disconnected mode.
- Live browser run (`php artisan serve` + Playwright): guest "Start sample
  action" and `/billing` redirect to sign-in; a signed-in session shows the
  AcmeOps timeline, executes an action (`status=executed`, effect
  `email_sent/applied`), undoes it (`status=undone`, effect `reverted`), and
  shows `Undo blocked (disabled)` for `move_money` with the reason
  `irreversible: transfer already executed` recorded as `action.undo_blocked`.
- A team rule override on `move_money` makes that team's action undoable, and
  the audit trail shows `action.undone — override: vendor refund recorded`.
- Webhook intake: no token → 401, revoked/unknown token → 401, valid token →
  201 and the action appears in the timeline; a free-plan team gets 403.
- CSV export returns the audit trail for the paid team and 403 for the free
  plan. `POST /stripe/webhook` reaches Cashier and the `WebhookReceived`
  listener in `AppServiceProvider` sets the team plan.
- `php artisan factory:db-status` reports DISCONNECTED/sqlite when the shared
  database is off, and a clear connection error when it is on but unreachable.

## Not verified (needs real credentials)

- A live WorkOS sign-in through the Albert Pass application: the callback code
  is written against the installed workos-php SDK, but the client ID and API
  key in `.env.example` are placeholders.
- A real Stripe Checkout subscription, portal and webhook signature with test
  keys; the plan-change listener is exercised by the test suite only.
- The shared iMac Postgres itself — only the disconnected SQLite path and the
  Postgres schema guard were exercised here.
