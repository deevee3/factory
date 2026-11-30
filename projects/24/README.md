# 24 — Serendipity discovery (Stumble Deck)

Naomi PRD: [PRD.md](PRD.md). GitHub issue names this folder. The PRD's
preproduction brand is **Stumble Deck**: Moss `#2F6B55`, Amber `#F2A654`,
Ink `#22313A`, Paper `#F7F4EF`, Plum `#7A4E72`, Fraunces headings with
IBM Plex Sans body, and a mark of five cards with one card tilted out of the
stack and an off-axis compass needle (`public/images/logo.svg`).

This folder is the real app, not the prototype page: a Laravel 12 app built
from the factory starter kit (`../starter-kit`) with WorkOS sign-in, Stripe
billing, the server-side draw engine, and every PRD page.

## What is built here

The PRD's "what the real build adds" is what lives in this folder. Discovery
is rule-based, not a feed: the prompt is matched against the stored keyword
map, each category's weight comes from the stored scoring table and the user's
own reactions, five cards are drawn, and no category appears more than twice
in a row.

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | The thesis, the prompt field, "Surprise me", the Free/Pilot pricing, and the sign-in link. "Surprise me" sends a guest to sign-in with the prompt preserved in the query string |
| Sign in | `/login`, `GET /auth/start`, `GET /authenticate` | WorkOS AuthKit sign-in through the shared Albert Pass application; the prompt survives the round trip in the session |
| Dashboard | `/dashboard` | Recent draws, saved count, plan status, the prompt box, and "Surprise me" |
| Discovery Draw | `GET /draw?prompt=...`, `GET /draws/{id}` | Runs the engine, stores the draw and its five cards, shows title, description, category and "why unexpected" |
| Reactions | `POST /draws/{id}/react` | "Interesting", "not for me", "save" — each stores a reaction, updates the user's category state, and confirms. "save" also stores the card |
| Saved Items | `/saved`, `DELETE /saved/{id}` | Lists saved cards, removes one; Pilot users export them as CSV or JSON |
| Weekly Card Sets | `/weekly`, `/weekly/{set}`, `/weekly/{set}/export` | Lists the stored sets. Free users get a "Subscribe" link to Billing; Pilot users open and export a set |
| Draw History | `/history` | Past draws with prompt, date, and the categories drawn; each links back to its stored draw page |
| Settings | `/settings`, `PUT /settings` | WorkOS profile read-only, editable display name and plan choice, saved-card export links for Pilot users, sign out |
| Billing | `/billing`, `POST /billing/subscribe`, `POST /billing/portal`, `POST /billing/cancel`, `GET /checkout/success`, `GET /checkout/cancel` | Free vs Pilot $5/mo, Stripe Checkout, billing portal, cancel, invoices, and the failed-payment state |

Seed data ships with the migrations, so `php artisan migrate` alone gives the
app a working deck on day one: the 20 PRD cards, the 10-keyword boost map, the
scoring table (base 10, saved 5, interesting 7, not-for-me 3), and one example
weekly card set (five cards) so the weekly page is a real page.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate            # SHARED_DB_ENABLED=false → local SQLite
php artisan serve
```

Open `http://localhost:8000`. The landing page needs no credentials.

`php artisan factory:db-status` prints whether the app is pointed at the shared
database, which connection it is using, and whether the app's tables exist.

## Shared database

With `SHARED_DB_ENABLED=true` the app uses the shared iMac Postgres, namespaced
by `DB_SCHEMA=serendipity` and the `serendipity_` table prefix:
`serendipity_users`, `serendipity_items`, `serendipity_keywords`,
`serendipity_category_weights`, `serendipity_draws`, `serendipity_draw_cards`,
`serendipity_reactions`, `serendipity_saved_items`, `serendipity_weekly_sets`,
`serendipity_weekly_set_items`, `serendipity_user_settings`,
`serendipity_user_category_states`, `serendipity_export_logs`. Apps sharing one
database never collide.

Set `SHARED_DB_ENABLED=false` to work offline against SQLite; the app code does
not change. Prompts, draws, cards, reactions, saves, weekly sets, plan status,
and export logs all live in the database — nothing product-relevant is kept in
the browser.

## Auth

Sign-in is WorkOS AuthKit with the shared Albert Pass client id and API key —
one WorkOS application for the whole factory, and this app registers only its
own redirect URL under it (`WORKOS_REDIRECT_URL`, default
`http://localhost:8000/authenticate`). There is no local password; the
`password` column stays nullable and is never written.

If `WORKOS_CLIENT_ID`/`WORKOS_API_KEY` are still the placeholders from
`.env.example`, `/auth/start` does not send the user to WorkOS. It returns to
`/login` with the message naming exactly which variables to set, so the missing
configuration is visible instead of an "Invalid client ID" page from WorkOS.

A callback without a `code` query parameter returns to `/login` with
"Sign-in was not completed. Please try again."

## Billing

Stripe is per-app: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` and
`STRIPE_PRICE_PILOT` are Stumble Deck's own products, and Cashier's webhook
endpoint is `POST /stripe/webhook`. The app's own listener on that webhook keeps
`serendipity_user_settings.plan` and `subscription_status` in step with Stripe;
a webhook-handling failure is logged, never shown as a broken page.

- Subscribe: Stripe Checkout → `plan = pilot`, `subscription_status = active`,
  weekly sets and exports unlock.
- Cancel: `subscription_status = canceled`, weekly sets and exports stop, saved
  cards remain.
- Failed payment: status `failed`, Pilot features disabled, Billing says so.

While the Stripe values are placeholders, checkout and the billing portal stay
off and the Billing page names the variables to set instead of failing.
Placeholders only — no real keys, secrets, or tokens are committed.

## Branding

`config/theme.php` carries the brand, with env overrides in `.env`
(`APP_NAME="Stumble Deck"`, `APP_TAGLINE`, `THEME_PRIMARY`, `THEME_ACCENT`,
`THEME_BACKGROUND`, `THEME_SURFACE`, `THEME_TEXT`, `THEME_MUTED`,
`THEME_FONT_SANS`, `THEME_FONT_DISPLAY`, `APP_LOGO=/images/logo.svg`). Landing,
sign-in, dashboard, draw, saved, weekly, history, settings, and billing all read
it, so the identity lives in one place.

## Tests

```bash
php artisan test
```

Covers the seeded deck, keyword boosts and scoring weights, the "no category
more than twice in a row" rule, the guest → sign-in redirect on every app page,
the draw → react → save → history flow, a reaction to a card not in the draw,
the WorkOS URL built for the shared Albert Pass application and its
not-configured failure path, weekly-set gating and CSV/JSON export, saved-item
remove and export, export logging, plan sync from a Stripe subscription record,
and the Billing page's active/cancelled/failed states.
