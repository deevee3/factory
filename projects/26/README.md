# 26 — Anti-marketing plain pages

Naomi PRD: PRD.md. GitHub issue names this folder. Prototype: single HTML page per the PRD, no login, no backend, no auth.

## PlainPage (the real build)

Built from the factory Laravel starter kit: WorkOS AuthKit sign-in (the shared
Albert Pass application), Stripe one-time plans (Template $49, Build $299),
and the shared iMac Postgres namespaced by `DB_SCHEMA=plainpage` with the PRD's
`am_` tables.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Open `http://localhost:8000`. Pages: `/` landing, `/pricing`, `/rules`,
`/p/{slug}` published plain page, `/dashboard`, `/pages/{id}` editor,
`/pages/{id}/preview`, `/brief`, `/settings`, `/billing`.

With `SHARED_DB_ENABLED=false` the app runs disconnected on local SQLite; the
app itself is not lost when it is disconnected from the shared database.

```bash
php artisan test
```
