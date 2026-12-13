# Vendigo

Vending-machine management platform (CSE471 Group 1). Laravel 12 · Blade · Tailwind 3 · MySQL 8 · Reverb.

| Doc | Read it for |
|---|---|
| [docs/REQUIREMENTS.md](docs/REQUIREMENTS.md) | What we are building (revised requirements, roles, business rules) |
| [docs/SKELETON.md](docs/SKELETON.md) | The shared base: schema, routes, seams, real-time, machine API, conventions |
| [docs/PLAN.md](docs/PLAN.md) | Who builds what, timeline, demo script |

> **Status:** skeleton in progress. See `docs/SKELETON.md` §18 for the step list (S0 done = project, auth scaffolding, tests, CI).

## Prerequisites

PHP 8.2 – 8.5 (with `pdo_mysql`, `mbstring`, `openssl`, `zip`, `curl`, `fileinfo`), Composer 2, Node 20+, MySQL 8, Git.

## Setup (≈10 minutes)

```powershell
git clone <repo-url> vendigo ; cd vendigo
composer install
npm install
copy .env.example .env
php artisan key:generate
```

1. Create two empty MySQL databases: **`vendigo`** and **`vendigo_test`** (utf8mb4).
2. Edit `.env`: set `DB_USERNAME` / `DB_PASSWORD` for your MySQL, and `MAPS_KEY` (your own Google Maps key, restricted to `http://localhost:8000/*`, with the **Maps JavaScript API** and the **Routes API** enabled; without Routes the machine page cannot draw a route). Leave the `*_DRIVER=fake` lines as they are until you build that integration.
3. Create the tables:

```powershell
php artisan migrate
```

4. Run everything:

```powershell
composer dev
```

App: http://localhost:8000

## Feature notes

- **Machine management (Member 1):** `/admin/machines` → *Add machine* (location picked on Google Maps; needs `MAPS_KEY`, and the **Geocoding API** on the same key for address search, otherwise click the map or type the coordinates). A machine's page allocates it to a company (fee waived = active at once), shows a new API token once, and retires / returns it to the pool.
- **Offline detection (Member 1):** `machines:detect-offline` runs every minute: an active machine silent for more than N hours ("Offline after" setting: company, then platform) turns Offline once, the owner and operators are notified, pins and pages update live, and it comes back online when it reports again. Demo: *Run offline check* on `/admin/machines`, or `php artisan machines:detect-offline --now="+2 days"`.

## Everyday commands

| Task | Command |
|---|---|
| Run tests (uses the `vendigo_test` database) | `php artisan test` |
| Fix code style | `./vendor/bin/pint` |
| Reset the dev database | `php artisan migrate:fresh --seed` *(seeders arrive in skeleton step S10)* |
| Build assets once | `npm run build` |

## Rules of the road

Only edit your own feature folders, branch per task (`feat/m<n>-<short>`), one reviewer per PR, never commit `.env` or API keys. Full rules: `docs/SKELETON.md` §17 and `docs/PLAN.md` §3.
