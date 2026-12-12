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

## Everyday commands

| Task | Command |
|---|---|
| Run tests (uses the `vendigo_test` database) | `php artisan test` |
| Fix code style | `./vendor/bin/pint` |
| Reset the dev database | `php artisan migrate:fresh --seed` *(seeders arrive in skeleton step S10)* |
| Build assets once | `npm run build` |

## Rules of the road

Only edit your own feature folders, branch per task (`feat/m<n>-<short>`), one reviewer per PR, never commit `.env` or API keys. Full rules: `docs/SKELETON.md` §17 and `docs/PLAN.md` §3.
