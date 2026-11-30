# 23 — Caregiving support for families (CareLoop)

Naomi PRD: [PRD.md](PRD.md). GitHub issue names this folder.

CareLoop is a real Laravel app built from the factory starter kit: WorkOS (Albert Pass)
sign-in, Stripe billing through Cashier, and a shared iMac-hosted Postgres database
namespaced with the `careloop_` prefix / `careloop` schema.

## Pages

| Route | Page |
|---|---|
| `/` | Landing: the story, plans, and the seeded demo household (read-only) |
| `/login`, `/auth/start`, `/authenticate` | WorkOS AuthKit sign-in through Albert Pass |
| `/dashboard` | Parent profile, due list, next action, quick add |
| `/tasks` | Add, edit, complete, delete, and assign care tasks |
| `/medications` | Medication schedule and refill due dates |
| `/appointments` | Provider visits and follow-ups |
| `/helpers` | Family helpers and their task assignments |
| `/notes` | Care notes and observations |
| `/summary` | Copyable plain-text care summary |
| `/settings` | Workspace name, parent name, account profile |
| `/billing` | Subscribe (Family $12/mo, Setup $99 one-time), cancel, plan status |

## Run it

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed          # seeds the rule tables + sample household
php artisan factory:db-status
php artisan serve
```

Disconnected development (no shared Postgres): set `SHARED_DB_ENABLED=false` and the app
runs on local SQLite with the same migrations and pages.

## Tests

```bash
php artisan test
```

## Notes

- Free plan: one workspace, up to 5 tasks, the short summary. Paid plan: unlimited
  records and the full summary export.
- Stripe products are per-app (`STRIPE_PRICE_FAMILY`, `STRIPE_PRICE_SETUP`); WorkOS
  credentials are the shared Albert Pass application. No real secret is committed —
  `.env.example` holds placeholders only.
- Out of scope per the PRD: medical records, HIPAA, provider integrations, AI chatbot,
  mobile app, caregiver marketplace, legal/regulatory features.
