# Demo guide

How to run Vendigo for a live demo on one laptop, what to click, and the logins. Everything here is dev/demo data.

**Letting an AI set it up for you:** point your assistant (Claude Code) at [DEMO_SETUP_FOR_AI.md](DEMO_SETUP_FOR_AI.md). It is an exact step-by-step runbook that keeps your data safe and verifies the result.

## 1. Before the demo (5 minutes)

1. **Start MySQL** (the `MySQL80` Windows service or XAMPP). Your data lives in the local `vendigo` database and survives restarts.
2. In the project folder run **one command**:

   ```powershell
   composer dev
   ```

   It starts everything: the app (http://localhost:8000), queue worker, real-time server (port 8080), Vite, the **machine simulator (http://localhost:8001)** and the scheduler. **You do not need a separate command for port 8001.** Only if you ever start pieces by hand: `php -S localhost:8001 -t simulator/public`.
3. Check the internet is on (Google Maps and directions need it) and `MAPS_KEY` is in `.env`.
4. Use **two browser profiles** (for example a normal window and an Incognito window), because logins are shared inside one browser profile. Normal window = public/user/admin, Incognito = operator phone view.

### Keeping your data safe

- **Never run `php artisan migrate:fresh`.** That wipes the database. Normal restarts do not touch data.
- To top the demo data back up without wiping anything, run `php artisan db:seed`. It is built from the JSON files in `database/data/` and is safe to repeat: it updates or fills what is missing and keeps what you have.
- A full backup of the current database is in `storage/app/backups/vendigo-demo.sql` (git-ignored, stays on your laptop). To restore it:

  ```powershell
  cmd /c '"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p vendigo < storage\app\backups\vendigo-demo.sql'
  ```

## 2. Logins (password for all demo accounts: `password`)

On the login page pick the tab that matches the role.

| Role | Tab | Email | What you see |
|---|---|---|---|
| Admin | **User** | `admin@vendigo.test` | Everything, all companies |
| Company PRAN | **Replenisher** | `pran@vendigo.test` | PRAN machines, stock, restock, sales, analytics |
| Company Akij | **Replenisher** | `akij@vendigo.test` | Same screens, different data |
| Operator | **Operator** | `rahim@vendigo.test` | PRAN operator with restock tasks (use a phone-size window) |
| User | **User** | `nadia@vendigo.test` | A normal visitor account |
| Applicant companies | Replenisher | `bengal@`, `freshbite@`, `dhakadairy@`, `quickmunch@`, `sunrise@` `vendigo.test` | Pending, rejected or suspended: for the admin approval demo |

The public finder (`/machines`) needs **no login**.

## 3. What we built

### Platform (skeleton and earlier work)
- Four roles (admin, company, operator, user) plus guests, with company data separated so one company never sees another's rows.
- Demo data: 29 machines in Dhaka, 7 companies, 27 products, about 11,000 sales over 30 days, notifications.
- Every admin, company and operator page filled with data; live updates over WebSockets (the "Live" pill, bell counter, stock and status changes with no reload).
- Admin approves, rejects, suspends and reinstates companies. Companies add operators (invite email, deactivate, assign machines).
- Machine API v1 with token or simulator-key login, atomic purchases (no overselling, proven by a concurrency test), heartbeats, rate limiting.
- Vending-machine simulator, scheduler jobs, CI on GitHub, docs and issue templates.

### Member 3 (your part)
- **M3-1 Public finder** (`/machines`): map and list, search by place, product or brand, filters (available to buy from, brand), hover card, detail panel with products and prices, **Get directions** (from your location or a typed place, walk or drive, distance and time), **Open demo machine**. Public data only: no sales, no stock counts.
- **M3-2 Restock**: the **Restock notice** button (company, My machines) creates a task with suggested quantities and hands it to the machine's operator; the operator's phone page updates live (about 1 second). Operator flow: Navigate, Collect each item, enter what was loaded, Done. Stock rises, the machine returns to Normal, a replenishment is recorded, the company is notified. The scheduled job creates the same tasks automatically for low stock.
- **M3-3 Sales entry** (company and admin, Sales > Add sales): manual form, and CSV import with template download, row-by-row checks, a downloadable error report and an "all or nothing" option. Imports only reach the company's own machines.
- **M3-4 Analytics**: 7, 30, 90 days or a custom range, totals, revenue-over-time line, top 10 machines by revenue, top 10 products by units, a live latest-sales ticker, and a by-company table for admin.
- **Also added**: product photos and company logos everywhere products appear (swap to Cloudinary any time), **Cash** payment (notes and coins, change returned) and a **multi-item cart** in the simulator.

## 4. Demo script (about 10 minutes)

1. **Guest finder (2 min)** Open http://localhost:8000/machines without logging in. Type `water`, set the filter to "Available to buy from", pick a brand. Hover a pin (name, brand, products with prices). Click a pin, then **Get directions** and type "Dhaka Medical College". Say: no stock numbers or sales are exposed.
2. **Buy from a machine (2 min)** Click **Open demo machine** (or http://localhost:8001/?machine=VND-0005). Tap two or three items, pay with **Cash**, show the change and the receipt.
3. **Company side (3 min)** In the other profile log in as `pran@vendigo.test` (Replenisher tab). Show the Live dashboard: the sale you just made appears. Open **Analytics** (change the range, top 10 lists, ticker). Open **Sales > Add sales**: add one sale by hand, then import `docs/demo/sales-import-demo.csv`: it imports 8 and reports the 2 bad rows (row 8 "six", row 10 unknown machine; row 1 is the header) with a downloadable error report.
4. **Restock and operator phone (3 min)** Open the operator in the Incognito window at phone size (F12, then Ctrl+Shift+M, 360 px), login `rahim@vendigo.test` (Operator tab) and open **My tasks**. As PRAN go to **My machines** and press **Restock notice** on a machine that has no open task: the task appears on the operator page by itself. On the phone: **Collect** each item, enter quantities, **Done**. Back as PRAN show stock raised and the machine back to Normal.
5. **Admin (optional, 1 min)** `admin@vendigo.test`: Approvals (approve or reject a pending company), Machines, Analytics for all companies.

Tip: before the demo, press **Restock notice** only on machines you have not used yet; a machine with an open task shows a "nothing to restock" warning instead.

## 5. If something goes wrong

| Problem | Fix |
|---|---|
| Map says "key missing" or does not load | `MAPS_KEY` in `.env`, restart `composer dev`; check internet |
| No live updates | Make sure `composer dev` is running (queue and real-time server); refresh once |
| Simulator page blank | Wait 2 seconds, or check port 8001 is not used by another program |
| Images missing | `php artisan db:seed` (fills product and logo images) |
| Data looks wrong or empty | `php artisan db:seed`, or restore the backup above |
| Port already in use | Close the old `composer dev` window first |
