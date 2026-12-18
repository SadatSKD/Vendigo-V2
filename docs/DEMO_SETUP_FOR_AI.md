# Demo setup runbook (for an AI assistant)

**Audience:** an AI coding assistant (for example Claude Code) that has shell access on the presenter's Windows laptop.
**Goal:** get Vendigo running and demo-ready, **without losing any existing data**. Follow the steps in order and stop at any step marked **STOP**.
The human-facing script is [DEMO.md](DEMO.md). This file is the exact setup workflow.

## Rules (read first)

1. **Never run `php artisan migrate:fresh`, `db:wipe`, `DROP DATABASE`, or `git clean`/`git reset --hard` on this project** unless the user types that exact request in chat. The presenter's demo data lives in the local MySQL database `vendigo`.
2. **Secrets stay in `.env` only.** Never print them, never write them into tracked files, never commit `.env`. If a value is missing (DB password, `MAPS_KEY`, mail keys), **ask the user**; do not invent one.
3. Shell is PowerShell on Windows. Project path (adjust if different): `C:\Web Projects\Vendigo-V2`.
4. Only stop processes you started yourself.
5. Do not commit or push unless the user asks.

## Step 0. Environment

```powershell
cd "C:\Web Projects\Vendigo-V2"
$env:PATH = "C:\xampp\php;$env:USERPROFILE\.composer-bin;$env:PATH"
php -v          # needs PHP 8.4 or newer
composer -V     # Composer 2
node -v         # Node 22
git status --short
git branch --show-current
```

If `php`, `composer` or `node` is missing, tell the user what to install (XAMPP PHP 8.4+, Composer 2, Node 22). **STOP** until fixed.

## Step 1. Get the right code

The demo branch is **`test-main`** (contains all four members' work). `member3-sadat` is equivalent plus nothing newer.

```powershell
git fetch origin
git checkout test-main      # if the working tree has local changes, STOP and ask the user first
git pull origin test-main
git log --oneline -3        # expect a "Merge pull request #26 ..." (or newer) at the top
```

If the project folder does not exist yet: `git clone https://github.com/SadatSKD/Vendigo-V2.git "C:\Web Projects\Vendigo-V2"` then `git checkout test-main`.

## Step 2. MySQL

The `MySQL80` (or `MySQL8`) Windows service must be running, MySQL 8.x on port 3306.

```powershell
Get-Service | Where-Object { $_.Name -like "*mysql*" } | Select-Object Name,Status
```

If not running: `Start-Service MySQL80`. If access is denied, ask the user.

Check whether the demo database already exists and has data (replace the password prompt by asking the user; never echo it):

```powershell
& "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p -e "SELECT COUNT(*) AS machines FROM vendigo.machines;"
```

- **Result 29 (or more):** the demo database is intact. Go to Step 3 and use **Path A**.
- **Table or database does not exist:** it is a fresh machine. Use **Path B** in Step 4.
- **Result is a small number but not 0:** the data is partial. Use **Path A** (the seeder fills the rest).

## Step 3. Dependencies and environment file

```powershell
composer install
npm install
if (-not (Test-Path .env)) { Copy-Item .env.example .env; php artisan key:generate }
```

Ensure `.env` has these keys (edit with the user's values; **ask** for the ones marked ask):

| Key | Value |
|---|---|
| `APP_URL` | `http://localhost:8000` |
| `DB_CONNECTION` / `DB_HOST` / `DB_PORT` | `mysql` / `127.0.0.1` / `3306` |
| `DB_DATABASE` | `vendigo` |
| `DB_USERNAME` | `root` (ask if different) |
| `DB_PASSWORD` | **ask the user** |
| `MAPS_KEY` | **ask the user** (needed for the map and directions) |
| `BROADCAST_CONNECTION` | `reverb` |
| `QUEUE_CONNECTION` | `database` |
| `SIMULATOR_URL` | `http://localhost:8001` |
| `SIMULATOR_KEY` | `demo-simulator-key` |
| `REVERB_*` / `VITE_REVERB_*` | keep the values from `.env.example` (they are local-only) |
| `CLOUDINARY_CLOUD_NAME` | optional (images work without it) |
| `MAIL_*` | optional (operator invite emails only) |

## Step 4. Database

**Path A: database already has data (the normal case on the presenter's laptop). Keeps all data.**

```powershell
php artisan migrate --force      # adds only missing tables/columns; "Nothing to migrate" is fine
php artisan db:seed --force      # idempotent: fills demo products, images, logos and missing rows, never deletes
```

**Path B: brand-new empty database (no tables).** Only here is a full seed correct.

```powershell
# create the empty database first (ask for the MySQL password):
& "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p -e "CREATE DATABASE IF NOT EXISTS vendigo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --force
php artisan db:seed --force
```

If the user has a backup file `storage\app\backups\vendigo-demo.sql` and wants their exact demo state, restore it instead of seeding (this overwrites the database, so **confirm with the user first**):

```powershell
cmd /c '"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p vendigo < storage\app\backups\vendigo-demo.sql'
```

## Step 5. Frontend assets

```powershell
npm run build       # expect: "built in ..." with no errors
```

(`composer dev` also runs Vite in dev mode. If a stale `public\hot` file exists while Vite is NOT running, delete that one file; the page will then use the built assets.)

## Step 6. Start everything

One command starts all six processes: the app (8000), queue worker, Reverb (8080), Vite (5173), the **simulator (8001)** and the scheduler.

```powershell
composer dev
```

Run it as a background/long-running process and keep it running for the whole demo. **No separate command is needed for port 8001.** Only if you must start pieces by hand:

```powershell
php artisan serve --port=8000
php artisan queue:listen --tries=1
php artisan reverb:start
php -S localhost:8001 -t simulator/public
php artisan schedule:work
```

If a port is already in use, find out what is using it before killing anything; only stop processes you started.

## Step 7. Verify (all must pass)

```powershell
# App up and public API returns the machines (expect 29 and no stock counts in the JSON)
(Invoke-RestMethod http://localhost:8000/api/public/machines).data.Count

# Simulator up
(Invoke-WebRequest "http://localhost:8001/?machine=VND-0005" -UseBasicParsing).StatusCode      # 200

# Products have images
php artisan tinker --execute="echo App\Models\Product::withoutTenancy()->whereNull('image_path')->count();"   # 0

# Optional full test run (uses the separate vendigo_test database, never the demo data). Expect 389+ passing.
php artisan test
```

In the browser (use the built-in or any browser):
1. http://localhost:8000/machines opens without login and shows a map with pins (needs internet and a valid `MAPS_KEY`).
2. Log in as `admin@vendigo.test` / `password` on the **User** tab: the dashboard loads.
3. http://localhost:8001/?machine=VND-0005 shows a vending machine with product pictures.

Report to the user: which path (A or B) was used, the test result, and anything that failed.

## Step 8. Hand over

Tell the user the app is ready and point them to [DEMO.md](DEMO.md) for the logins and the 10-minute script. Remind them:
- Use two browser profiles (logins are shared inside one profile).
- Never run `migrate:fresh` before the demo.
- Press **Restock notice** only on machines without an open task (VND-0002, VND-0005, VND-0008 may already have one from earlier testing).
- Keep `composer dev` running.

## Troubleshooting for the assistant

| Symptom | Likely cause and fix |
|---|---|
| `Access denied for user 'root'` | Wrong `DB_PASSWORD` in `.env`. Ask the user; do not guess. Note that `mysqldump` and `mysql` from XAMPP cannot talk to MySQL 8: use the MySQL Server 8.0 `bin` folder shown above. |
| `SQLSTATE ... Unknown database 'vendigo'` | Fresh machine: use Path B. |
| Map shows "Map key missing" | `MAPS_KEY` missing in `.env`; ask the user, then restart `composer dev`. |
| Blank simulator | Wait a couple of seconds, then check `http://localhost:8001`; make sure the app on 8000 is up (the simulator calls it). |
| No live updates | Queue worker or Reverb is not running; `composer dev` must stay running. |
| Port in use (8000/8001/8080/5173) | Another process holds it: identify it with `Get-NetTCPConnection -LocalPort <port>` and ask before stopping anything you did not start. |
| Styles look broken | `npm run build`, or make sure Vite is running. |
| Images missing | `php artisan db:seed --force`. |

## Facts the assistant may need

- Demo logins (password `password`): `admin@vendigo.test` (User tab), `pran@vendigo.test` and `akij@vendigo.test` (Replenisher tab), `rahim@vendigo.test` (Operator tab), `nadia@vendigo.test` (User tab).
- Sample CSV for the sales import demo: `docs/demo/sales-import-demo.csv` (imports 8 rows, reports 2 bad rows).
- Seed data comes from `database/data/*.json` through the seeders in `database/seeders`; all are idempotent.
- Tests use the `vendigo_test` database (configured in `phpunit.xml`); they never touch `vendigo`.
