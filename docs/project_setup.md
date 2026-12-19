# Vendigo — Project Setup (view it in the browser)

How to run Vendigo on your own computer, open it at `localhost`, and look at the database in MySQL Workbench.
For the full team setup see [README.md](README.md). **Dev-only credentials below — never reuse them on a real server.**

---

## 1. Open the project in the browser

### One-time: make `php` and `composer` available in PowerShell

PHP comes from XAMPP and Composer is installed per-user. Either run this at the start of each terminal session:

```powershell
$env:PATH = "C:\xampp\php;$env:USERPROFILE\.composer-bin;$env:PATH"
```

or add `C:\xampp\php` and `C:\Users\<you>\.composer-bin` to your Windows **PATH** permanently (Start → "Edit environment variables").

### Start the app

Make sure the **MySQL** service is running (it is a Windows service called `MySQL8`/`MySQL80`), then, in the project folder:

```powershell
cd "C:\Web Projects\Vendigo-V2"
composer dev
```

`composer dev` starts the web server, the queue worker, the Reverb WebSocket server (port 8080) and Vite together. It also starts the vending-machine simulator on port 8001. Live updates need the queue worker running, because broadcasts are queued.

**Simplest alternative** (if you only want to look at pages; assets are already built):

```powershell
php artisan serve
```

Stop everything with **Ctrl + C**.

### URLs

| What | URL |
|---|---|
| App home | http://localhost:8000 |
| Log in | http://localhost:8000/login |
| Register (normal user) | http://localhost:8000/register |
| Dashboard (after login) | http://localhost:8000/dashboard |
| Design system / component showcase (log in first, local only) | http://localhost:8000/design |
| Vending-machine simulator | http://localhost:8001 |

> If styles look broken, run `npm run build` once (or keep `npm run dev` running).

---

## 2. Initial admin login

| | |
|---|---|
| **URL** | http://localhost:8000/login |
| **Email** | `admin@vendigo.test` |
| **Password** | `password` |

This account is created by the database seeder. If it is ever missing or you changed it, restore it with:

```powershell
php artisan db:seed
```

Wipe everything and start from scratch (tables **and** data), then re-create the admin:

```powershell
php artisan migrate:fresh --seed
```

### Demo machines (29 Dhaka campuses)

`php artisan db:seed` also loads 29 demo machines (public and private universities, colleges and high schools in Dhaka) from [`database/data/demo_machines.json`](../database/data/demo_machines.json), so the map and every machine page have data from day one. They are split across two demo companies, with a mix of states (active, in the pool, reserved, suspended; normal, low stock, empty, offline).

| Demo company login | Password |
|---|---|
| `pran@vendigo.test` | `password` |
| `akij@vendigo.test` | `password` |

Stock and sales come from [`database/data/demo_inventory.json`](../database/data/demo_inventory.json): 12 products (6 per company), 8 slots per machine, stock levels chosen so the map shows normal, low-stock and empty machines, and about 11,000 generated sales over the last 30 days (same numbers for everyone). Click a pin on the map to see stock per slot and units sold (admins and the owning company only).

Edit either JSON (coordinates are approximate) and re-run `php artisan db:seed --class=DemoMachinesSeeder`. It is safe to run repeatedly. Dev-only passwords: never reuse them in production.


### Demo data for the whole admin panel

`php artisan db:seed` (or `migrate:fresh --seed`) fills **every admin page**. The data lives in JSON files, so you can read and edit it:

| File | What it holds |
|---|---|
| [`demo_machines.json`](../database/data/demo_machines.json) | 29 machines on Dhaka campuses |
| [`demo_inventory.json`](../database/data/demo_inventory.json) | products, slots, stock levels, sales rates (about 11,000 generated sales) |
| [`demo_people.json`](../database/data/demo_people.json) | regular users, extra companies (3 pending, 1 rejected, 1 suspended), operators |
| [`demo_authority.json`](../database/data/demo_authority.json) | machine applications, allocations, payments |
| [`demo_activity.json`](../database/data/demo_activity.json) | faults, audit log, settings, exports |
| [`demo_restock.json`](../database/data/demo_restock.json) | restock notices, tasks and past restock visits (company and operator pages) |
| [`demo_notifications.json`](../database/data/demo_notifications.json) | bell and inbox notifications for admin, companies, operators and users |

Demo logins (dev only, password `password` for all): `admin@vendigo.test`, `pran@vendigo.test`, `akij@vendigo.test`, regular users such as `nadia@vendigo.test`, and operators `rahim4821`, `karim3057`, `jamal7712` (PRAN) and `shakil1946`, `mamun6203` (Akij) on the Operator tab.

After editing a JSON file, re-run `php artisan db:seed`. It is safe to repeat: rows are matched by code, email or transaction ID, and the audit log is replaced.
Notes:
- This account has the `admin` role in the database. Role-based redirects (`/admin`) arrive in skeleton step S2, and the other demo logins (PRAN, Akij, operators, users — see `SKELETON.md` §16) in S10. Until S2 the admin still lands on the Breeze dashboard.
- Change this password (Profile page) if the app is ever reachable from outside your computer.

---

## 3. MySQL Workbench connection

Create (or edit) a connection with exactly these values — they match the connection screen you showed:

| Setting | Value |
|---|---|
| Connection Name | `Vendigo-V2` |
| Connection Method | Standard (TCP/IP) |
| Hostname | `localhost` (or `127.0.0.1`) |
| Port | `3306` |
| Username | `root` |
| Password | click **Store in Vault…** and enter your local MySQL root password — the same value as `DB_PASSWORD` in your local `.env` file |
| Default Schema | `vendigo` *(optional; or leave blank)* |

Click **Test Connection**, then **OK**, and open the connection.

### Databases

| Schema | Used for |
|---|---|
| `vendigo` | The real dev data you see in the app |
| `vendigo_test` | Automated tests only (`php artisan test`). It is wiped on every run — never put data you care about here |

### Looking around

Double-click `vendigo` in the **Schemas** panel (left) → **Tables** → right-click a table → **Select Rows – Limit 1000**. You will see the Laravel tables (`sessions`, `cache`, `jobs`, `migrations`, …) and all the Vendigo tables (`users`, `distributors`, `machines`, `machine_slots`, `products`, `sales`, `faults`, `audit_logs`, …). They are empty except `users` until the demo seeder arrives in skeleton step S10.

Quick check that the admin exists:

```sql
SELECT id, name, email, email_verified_at FROM vendigo.users;
```

> The database password is deliberately **not** written in this file (it would end up in git). It lives only in your local `.env`.

---

## 4. Email (operator invitations and other mail)

By default `MAIL_MAILER=log`, so emails are only written to `storage/logs/laravel.log`. Nothing is sent. That is enough for most work.

To **see the real invitation email** (the operator ID and the "Set your password" link), use the free **Mailtrap sandbox**. It catches every email in a test inbox, never delivers it to the real address, and needs no domain:

1. Create a free account at https://mailtrap.io and open **Email Testing → Inboxes → My Sandbox**.
2. Copy the number in the inbox URL (`.../inboxes/<number>/messages`): that is your sandbox ID.
3. Create an API token: **Settings → API Tokens → Add Token** (give it access to your account and the inbox).
4. Put this in **your own `.env`** (never commit it, and never put the token in `.env.example`):

```env
MAIL_MAILER=mailtrap-sdk
MAIL_FROM_ADDRESS="noreply@vendigo.test"
MAILTRAP_HOST=sandbox.api.mailtrap.io
MAILTRAP_API_KEY=<your token>
MAILTRAP_SANDBOX_ID=<your inbox number>
```

5. Clear the config cache and send a test email:

```powershell
php artisan config:clear
```

```powershell
php artisan mail:test anyone@example.com
```

Open https://mailtrap.io/inboxes: the message should be there. Now "Add operator" (M1-4) emails land in the same inbox.

### Real delivery with Gmail (free, for demos)

The sandbox never delivers. To email real addresses without owning a domain, send through Gmail SMTP with an **app password** (not your normal password):

1. Turn on 2-Step Verification for the Gmail account.
2. Create an app password at https://myaccount.google.com/apppasswords (name it "Vendigo") and copy the 16 characters.
3. Put this in **your own `.env`** (never commit it):

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=<your gmail address>
MAIL_PASSWORD=<16-character app password, no spaces>
MAIL_FROM_ADDRESS="<your gmail address>"
```

4. `php artisan config:clear`, then `php artisan mail:test <a real address>`.

Gmail always shows your Gmail address as the sender, and allows a few hundred emails a day. Revoke the app password at the same page when you no longer need it. Switch back by setting `MAIL_MAILER=mailtrap-sdk` (sandbox) or `log`.

Notes:
- Do not use Mailtrap's `demomailtrap.co` demo sender: it can only email the account owner.
- Real delivery (to actual inboxes) needs a verified sending domain, or Gmail SMTP: see "Real delivery with Gmail" below.
- Mail is sent when the code runs, so operator invitations are sent immediately; other notifications go through the queue worker that `composer dev` starts.

---

## 5. Troubleshooting

| Problem | Fix |
|---|---|
| `php` / `composer` is not recognized | Run the PATH line in §1 |
| Browser says "connection refused" on :8000 | The server is not running — start `php artisan serve` |
| "SQLSTATE[HY000] [1045] Access denied" | Wrong `DB_USERNAME` / `DB_PASSWORD` in `.env` |
| "SQLSTATE[HY000] [2002]" / can't connect | MySQL service is stopped: open **Services** → start `MySQL8`/`MySQL80` |
| "Unknown database 'vendigo'" | Create it: `CREATE DATABASE vendigo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` (and the same for `vendigo_test`) |
| Page is unstyled | `npm install` then `npm run build` |
| Changed `.env` but nothing changed | `php artisan config:clear`, then restart the server |
| Port 8000 already in use | `php artisan serve --port=8010` and open http://localhost:8010 |

## Machine API (try it without the simulator)

The simulator (below) is the friendly way to use the API; you can also call it directly. The demo key comes from `SIMULATOR_KEY` in `.env` (default `demo-simulator-key`, refused when `APP_ENV=production`).

```powershell
curl.exe -H "X-Simulator-Key: demo-simulator-key" http://localhost:8000/api/v1/machines/VND-0001
curl.exe -X POST -H "Accept: application/json" -H "X-Simulator-Key: demo-simulator-key" -d "slot_code=A1" http://localhost:8000/api/v1/machines/VND-0001/purchase
```

A purchase lowers the stock, records a sale and pushes live updates to the admin and company pages. Answers: `201` sold, `404` no such slot, `409` sold out, `423` machine not in service, `401` bad key, `429` over 60 requests a minute. A real machine uses a token instead: `php artisan machine:token VND-0001` prints one (shown once) to send as `X-Machine-Token`. Full contract: [SKELETON.md](SKELETON.md) section 14.

`php artisan test` includes `tests/Concurrency`: three separate PHP processes buy the last item at once, and exactly one gets `201`.

## Vending-machine simulator

`composer dev` starts it on http://localhost:8001 (or run `php -S localhost:8001 -t simulator/public` yourself). Open `http://localhost:8001/?machine=VND-0001`, or leave off the machine to pick one from a list. Tap an item, choose bKash or Card (a fake 2-second payment), and the machine dispenses it. The purchase is a real sale: the stock drops, the map pin can change colour, and the admin and company pages update live.

It needs no setup: it talks to the app on `http://localhost:8000` with the default demo key. If you changed `SIMULATOR_KEY` in the main `.env`, copy `simulator/.env.example` to `simulator/.env` and set the same key. The key stays in PHP on the server, never in the browser. It is plain PHP and vanilla JS, no build step: `simulator/public/index.php` is the screen and `simulator/public/proxy.php` forwards to the Vendigo API.

## Scheduled jobs

Four jobs are on the schedule (see `routes/console.php`): `machines:detect-offline` every minute, `restock:auto-generate` every 15 minutes, `authority:check-expiry` daily 00:05 and `authority:remind` daily 08:00. They are stubs that only log "not implemented" until their owners build them (the class comment in `app/Console/Commands` names the owner). `composer dev` runs `php artisan schedule:work` so they fire locally; `php artisan schedule:list` shows them.
