# Vendigo

Vending-machine management platform (CSE471 Group 1). Laravel 12 · Blade · Tailwind 3 · MySQL 8 · Reverb (real-time).

Vendigo owns the machines and leases them to companies (PRAN, Akij …) that stock and run them. Companies, their operators, admins and the public each get their own screens, and everything updates live.

| Doc | Read it for |
|---|---|
| [docs/WALKTHROUGH.md](docs/WALKTHROUGH.md) | **Start here**: a 15-minute tour for new team members |
| [docs/project_setup.md](docs/project_setup.md) | Full setup, demo data and logins, email, simulator, troubleshooting |
| [docs/REQUIREMENTS.md](docs/REQUIREMENTS.md) | What we are building (roles, business rules, every feature) |
| [docs/SKELETON.md](docs/SKELETON.md) | The shared base: schema, routes, services, real-time, machine API, conventions |
| [docs/PLAN.md](docs/PLAN.md) | Who builds what, timeline, demo script |
| [docs/issues/](docs/issues/) | One task per feature (also created as GitHub issues) |

> **Status:** the skeleton is complete (steps S0–S11). Every page opens with demo data, the machine API and simulator work, and real-time updates are wired. What remains is each member's feature work: forms, actions and the integrations.

## Prerequisites

PHP 8.2 – 8.5 (with `pdo_mysql`, `mbstring`, `openssl`, `zip`, `curl`, `fileinfo`), Composer 2, Node 20+, MySQL 8, Git.

## Setup (≈10 minutes)

```powershell
git clone https://github.com/SadatSKD/Vendigo-V2.git ; cd Vendigo-V2
composer install
npm install
copy .env.example .env
php artisan key:generate
```

1. Create two empty MySQL databases: **`vendigo`** and **`vendigo_test`** (utf8mb4).
2. Edit `.env`: set `DB_USERNAME` / `DB_PASSWORD` for your MySQL, and `MAPS_KEY` (your own Google Maps key, restricted to `http://localhost:8000/*`, with the **Maps JavaScript API** and the **Routes API** enabled). Leave the `*_DRIVER=fake` lines as they are until you build that integration.
3. Create the tables and the demo world:

```powershell
php artisan migrate --seed
```

4. Run everything:

```powershell
composer dev
```

App: http://localhost:8000 · Simulator: http://localhost:8001 · Admin login `admin@vendigo.test` / `password` (more logins in [docs/project_setup.md](docs/project_setup.md)).

## Feature notes

- **Machine management (Member 1):** `/admin/machines` → *Add machine* (location picked on Google Maps; needs `MAPS_KEY`, and the **Geocoding API** on the same key for address search, otherwise click the map or type the coordinates). A machine's page allocates it to a company (fee waived = active at once), shows a new API token once, and retires / returns it to the pool.
- **Offline detection (Member 1):** `machines:detect-offline` runs every minute: an active machine silent for more than N hours ("Offline after" setting: company, then platform) turns Offline once, the owner and operators are notified, pins and pages update live, and it comes back online when it reports again. Demo: *Run offline check* on `/admin/machines`, or `php artisan machines:detect-offline --now="+2 days"`.

## Everyday commands

| Task | Command |
|---|---|
| Run tests (uses the `vendigo_test` database) | `php artisan test` |
| Fix code style | `./vendor/bin/pint` |
| Reset the dev database to the demo world | `php artisan migrate:fresh --seed` |
| Build assets once | `npm run build` |
| Create issues from `docs/issues` (once, needs `gh`) | `.\scripts\create-issues.ps1` |

## Rules of the road

Only edit your own feature folders, branch per task (`feat/m<n>-<short>`), one reviewer per PR, never commit `.env` or API keys. Full rules: [docs/SKELETON.md](docs/SKELETON.md) §17 and [docs/PLAN.md](docs/PLAN.md) §3.
