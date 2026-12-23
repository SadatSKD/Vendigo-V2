# Vendigo â€” Skeleton Specification

> The **skeleton** is everything that must exist **before** teammates write feature code: project setup, database, auth, roles, layout, empty-but-routable pages for every feature, shared service interfaces, fake external APIs, real-time plumbing, the machine API and a working simulator.
> After the skeleton is merged, each member only fills in their own pages and never needs to edit shared files.
>
> Requirements: [REQUIREMENTS.md](REQUIREMENTS.md) Â· Task split: [PLAN.md](PLAN.md)

**The one-sentence test:** *after the skeleton, you can log in as every role, click every menu item (each opens a stub page naming its owner), and buy a product in the simulator and watch a map pin change colour live.*

---

## 1. Design principles (why the skeleton looks like this)

1. **Every feature already has a home.** All routes, controllers, views, nav items and tables exist as stubs on day 1 â†’ teammates fill in, they don't create structure â†’ almost no merge conflicts.
2. **One owner per folder.** Each feature lives in `app/Modules/<Feature>/`; only its owner edits it.
3. **The skeleton owns the database.** All migrations, models, factories and seeders are written once, upfront. Changes later go through a small PR reviewed by the skeleton owner.
4. **Cross-member needs go through interfaces**, not by reaching into someone's code (Â§11). Each interface has a working thin default so nothing is blocked.
5. **Every external API has a fake driver.** No keys needed to develop; flip one `.env` line to use the real API (Â§12).
6. **Tenant isolation is automatic** (global scope), not something each member remembers.
7. **Real-time is plumbing, not a feature.** Events/channels are defined once (Â§13).
8. **Mobile-first UI kit** so all pages look like one product.

---

## 2. Architecture

```
 Browser (Blade + Tailwind + Echo)                       Simulator (:8001)
   â”‚  HTTP                    â”‚  WebSocket                  plain PHP + JS
   â–¼                          â–¼                                â”‚ HTTPS/JSON  X-Simulator-Key
â”Œâ”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”  â—„â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”˜   POST /api/v1/machines/{code}/purchase
â”‚ Laravel 12 app (:8000)               â”‚
â”‚  app/Modules/*  (features)           â”‚â”€â”€â–º Reverb WebSocket server (:8080)  (broadcasts events)
â”‚  app/Services   (shared seams)       â”‚â”€â”€â–º Queue worker   (mail, exports, notifications)
â”‚  app/Integrations (API adapters)     â”‚â”€â”€â–º Scheduler      (offline, expiry, reminders, auto-tasks)
â””â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”¬â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”˜
                â”‚ Eloquent
              MySQL 8
   External: Google Maps Â· Google Directions Â· Mailtrap Email API Â· SSLCommerz Â· Google Sheets
```

Five local processes. `composer dev` starts them all (Â§5).

---

## 3. Stack and packages

| Concern | Choice |
|---|---|
| Language / framework | PHP 8.2+, **Laravel 12** (11.x is EOL with open advisories; Composer refuses to install it) |
| Auth scaffolding | **Laravel Breeze (Blade)**, then customised (login by email *or* user ID, role tabs) |
| UI | Blade + Tailwind CSS 3 (via Vite), Alpine.js (comes with Breeze) |
| DB / ORM | MySQL 8.0 / Eloquent |
| Real-time | `laravel/reverb` + `laravel-echo` + `pusher-js` |
| Queue / cache / session | `database` driver (no Redis needed) |
| Mail | Laravel Mail â†’ **Mailtrap Email API** (`MAIL_MAILER=mailtrap-sdk`) |
| Payments | SSLCommerz sandbox via Laravel `Http` client (no third-party wrapper) |
| Maps / Directions | Google Maps JS API (+ Directions service) |
| Sheets | `google/apiclient` |
| QR | `simplesoftwareio/simple-qrcode` |
| CSV | `league/csv` |
| Tests / style | Pest, Laravel Pint |
| CI | GitHub Actions: pint + pest on every PR |

Role handling is a plain `role` column + middleware (no Spatie): there are only four fixed roles.

---

## 4. Repository layout

```
vendigo/
â”œâ”€ app/
â”‚  â”œâ”€ Models/                 # ALL models (skeleton). Shared, read by everyone
â”‚  â”œâ”€ Enums/                  # Role, MachineLifecycle, OperationalStatus, FaultStatus, â€¦
â”‚  â”œâ”€ Policies/               # one per model (skeleton writes the tenant rules)
â”‚  â”œâ”€ Http/Middleware/        # EnsureRole, EnsureApproved
â”‚  â”œâ”€ Services/               # shared seams (Â§11)  â† thin defaults by skeleton
â”‚  â”œâ”€ Integrations/           # API adapters + fakes (Â§12)
â”‚  â”œâ”€ Events/                 # broadcast events (Â§13)
â”‚  â”œâ”€ Support/                # BelongsToDistributor trait, helpers
â”‚  â””â”€ Modules/                # â˜… one folder per feature, one owner each
â”‚     â”œâ”€ Machines/            #  M1-1   (Http/Controllers, Http/Requests, Actions)
â”‚     â”œâ”€ Stock/               #  M1-2
â”‚     â”œâ”€ Faults/              #  M1-3
â”‚     â”œâ”€ Company/             #  M1-4
â”‚     â”œâ”€ Applications/        #  M2-1   (+ Payments/)
â”‚     â”œâ”€ Status/              #  M2-2
â”‚     â”œâ”€ Notifications/       #  M2-3
â”‚     â”œâ”€ Authority/           #  M2-4
â”‚     â”œâ”€ Finder/              #  M3-1
â”‚     â”œâ”€ Restock/             #  M3-2
â”‚     â”œâ”€ Sales/               #  M3-3
â”‚     â”œâ”€ Analytics/           #  M3-4
â”‚     â”œâ”€ Catalog/             #  M4-1
â”‚     â”œâ”€ Replenishments/      #  M4-2
â”‚     â”œâ”€ Audit/               #  M4-3
â”‚     â”œâ”€ Settings/            #  M4-4   (+ Exports/)
â”‚     â””â”€ Api/                 #  skeleton: machine API (S-3)
â”œâ”€ config/vendigo.php         # fees, defaults, driver switches
â”œâ”€ config/navigation.php      # sidebar items for every role (pre-filled, Â§8)
â”œâ”€ database/{migrations,factories,seeders}
â”œâ”€ resources/
â”‚  â”œâ”€ views/
â”‚  â”‚  â”œâ”€ layouts/             # app.blade.php, guest.blade.php, public.blade.php
â”‚  â”‚  â”œâ”€ components/ui/       # UI kit (Â§9)
â”‚  â”‚  â”œâ”€ components/map/      # map-preview, location-picker (M1 fills picker)
â”‚  â”‚  â””â”€ modules/<feature>/   # that feature's Blade views
â”‚  â””â”€ js/                     # app.js, echo.js, map.js
â”œâ”€ routes/
â”‚  â”œâ”€ web.php                 # includes every file below, never edited again
â”‚  â”œâ”€ api.php                 # machine API
â”‚  â”œâ”€ channels.php            # broadcast auth
â”‚  â””â”€ modules/                # â˜… one route file per feature (owner edits only theirs)
â”œâ”€ simulator/                 # separate app, own port (Â§14)
â”‚  â”œâ”€ public/index.php, app.js, styles.css
â”‚  â””â”€ .env (VENDIGO_URL, SIMULATOR_KEY)
â”œâ”€ tests/Feature/<Feature>/
â”œâ”€ .github/workflows/ci.yml
â”œâ”€ .github/CODEOWNERS
â”œâ”€ README.md                  # setup in 10 commands
â””â”€ SKELETON.md PLAN.md REQUIREMENTS.md
```

**Every feature folder is created by the skeleton with:** a controller with stub actions returning the stub view, a `routes/modules/<feature>.php` with all named routes, a stub Blade page, and an empty Pest test file.

The **stub view** is a banner: *"Feature M2-2 Machine status â€” owner: Member 2 â€” not built yet"* + the planned URL and role. This makes progress visible.

---

## 5. Local environment, ports and commands

| Process | Port | Command |
|---|---|---|
| Laravel app | 8000 | `php artisan serve` |
| Vite | 5173 | `npm run dev` |
| Reverb (WebSocket) | 8080 | `php artisan reverb:start` |
| Queue worker | â€“ | `php artisan queue:work` |
| Scheduler | â€“ | `php artisan schedule:work` |
| **Simulator** | **8001** | `php -S localhost:8001 -t simulator/public` |

`composer dev` runs all six (via `npx concurrently`). README setup:

```powershell
git clone <repo> ; cd vendigo
composer install ; npm install
copy .env.example .env ; php artisan key:generate
# create MySQL db "vendigo", set DB_* in .env
php artisan migrate:fresh --seed
composer dev
```

### `.env` keys (all in `.env.example`; real secrets never committed)

```
APP_URL=http://localhost:8000
DB_DATABASE=vendigo
QUEUE_CONNECTION=database  SESSION_DRIVER=database  CACHE_STORE=database
BROADCAST_CONNECTION=reverb  REVERB_APP_ID= REVERB_APP_KEY= REVERB_APP_SECRET= REVERB_HOST=localhost REVERB_PORT=8080

# driver switches: fake | real
MAPS_KEY=                 # needed for the map itself
DIRECTIONS_DRIVER=fake
MAIL_MAILER=log           # log | mailtrap-sdk
MAILTRAP_API_KEY=
PAYMENT_DRIVER=fake       # fake | sslcommerz
SSLCOMMERZ_STORE_ID=  SSLCOMMERZ_STORE_PASSWORD=  SSLCOMMERZ_SANDBOX=true
SHEETS_DRIVER=fake        # fake | google
GOOGLE_SERVICE_ACCOUNT_JSON=storage/app/google-service-account.json

SIMULATOR_URL=http://localhost:8001
SIMULATOR_KEY=demo-simulator-key     # shared secret, dev only
```

Google Maps JS needs a key even in development (domain-restrict it to `localhost`). Each member who owns an API creates their own key and puts it in their local `.env`; the team shares **no** secrets in chat or git.

---

## 6. Database (written once by the skeleton)

Conventions: `id` bigint, `created_at/updated_at` on every table, money as `decimal(12,2)` BDT, enums as PHP backed enums stored as strings, `distributor_id` on every tenant table (indexed).
`â˜…` = tenant table (gets the global scope). **Primary feature** = who builds the UI/logic around it (anyone may *read*).

| Table | Key columns | Primary feature |
|---|---|---|
| `users` | name, email (unique), phone, password (nullable until operator sets it), `role` (admin/distributor/operator/user), `user_code` (unique, nullable; operators), `distributor_id` (operators â†’ their company), `status` (active/inactive), invite_token_hash, invite_expires_at, last_login_at | S-1 / M1-4 |
| `distributors` | owner_user_id, company_name, brand, trade_license_no, tin, address, phone, email, logo_path, `status` (pending/approved/rejected/suspended), reviewed_by, reviewed_at, review_note | M1-4 (form) / M2-1 (approval) |
| `machines` | code (unique `VND-0001`), name, model, address, lat, lng, contact_name, contact_phone, `lifecycle` (available/reserved/active/suspended/retired), `operational_status` (cached), `distributor_id` null = Vendigo pool, assigned_operator_id, api_token_hash, last_reported_at, low_stock_threshold null, soft deletes | M1-1 |
| `machine_applications` | applicant_user_id, machine_id, business_name, business_type, trade_license_no, address, phone, message, `status` (submitted/more_info_requested/approved/rejected/paid/cancelled), admin_note, reviewed_by, reviewed_at. **Unique (applicant_user_id, machine_id)** | M2-1 |
| `machine_allocations` â˜… | machine_id, distributor_id, application_id null, starts_at, valid_until, `status` (pending_payment/active/expired/suspended/ended), fee_waived, suspended_reason | M2-1 / M2-4 |
| `payments` | payer_user_id, distributor_id null, payable_type, payable_id (application or allocation), kind (application_fee/renewal_fee), amount, currency, gateway, tran_id (unique), val_id, `status` (pending/paid/failed/cancelled), paid_at, gateway_payload json, receipt_no (unique) | M2-1 |
| `products` â˜… | distributor_id, name, brand, category, sku, unit_price, image_path, is_active | M4-1 |
| `machine_slots` | machine_id, slot_code, product_id, capacity, current_qty, low_stock_threshold null. **Unique (machine_id, slot_code)** | M4-1 (setup) / M1-2 (qty) |
| `stock_entries` | machine_slot_id, machine_id, qty_before, qty_after, source (manual/api/restock/sale), recorded_by null, recorded_at | M1-2 |
| `sales` â˜… | machine_id, machine_slot_id, product_id, distributor_id, quantity, unit_price, total, source (simulator/manual/csv), sold_at, import_batch_id null | M3-3 |
| `sales_import_batches` â˜… | distributor_id, uploaded_by, filename, rows_total, rows_ok, rows_failed, errors json | M3-3 |
| `restock_notices` â˜… | machine_id, distributor_id, created_by null (null = auto), reason, status (open/acknowledged/closed) | M3-2 |
| `restock_tasks` â˜… | machine_id, distributor_id, operator_id null, notice_id null, source (auto/notice/manual), status (pending/in_progress/completed/cancelled), scheduled_for, started_at, completed_at | M3-2 |
| `restock_task_items` | restock_task_id, machine_slot_id, product_id, suggested_qty, restocked_qty null, collected_at null, done_at null | M3-2 |
| `replenishments` â˜… | restock_task_id null, machine_id, distributor_id, operator_id, performed_at | M4-2 (written by M3-2) |
| `replenishment_items` | replenishment_id, machine_slot_id, product_id, qty_before, qty_added, qty_after | M4-2 |
| `faults` | machine_id, distributor_id null (pool machines), reported_by null, reporter_name, reporter_contact, source (web/qr), type, category (minor/hardware), severity (low/medium/high), description, `status` (reported/assigned/escalated/resolved/closed), assigned_to null, escalated_at, resolution_notes, resolved_at, closed_at, closed_by | M1-3 |
| `notifications` | Laravel's standard table (uuid, type, notifiable, data json, read_at) | M2-3 |
| `audit_logs` | user_id null, distributor_id null, action (string, dotted: `machine.updated`), subject_type, subject_id, meta json (before/after), ip, user_agent, created_at (no updated_at; **no update/delete ever**) | S-7 writes / M4-3 reads |
| `settings` | distributor_id null (null = platform), key, value json. **Unique (distributor_id, key)** | M4-4 |
| `exports` | user_id, distributor_id, dataset, format (csv/sheets), status, file_path, sheet_url | M4-4 |
| `jobs`, `failed_jobs`, `sessions`, `cache`, â€¦ | Laravel standard | â€” |

Settings keys (seeded): `platform.application_fee=5000`, `platform.renewal_fee=5000`, `platform.authority_days=365`, `platform.low_stock_default=3`, `platform.offline_hours=24`; company overrides: `low_stock_default`, `offline_hours`.

Important indexes: `machines(lifecycle, distributor_id)`, `machines(lat,lng)`, `sales(distributor_id, sold_at)`, `sales(machine_id, sold_at)`, `stock_entries(machine_id, recorded_at)`, `audit_logs(user_id, created_at)`, `audit_logs(action, created_at)`.

**Enums** (in `app/Enums`): `Role`, `MachineLifecycle`, `OperationalStatus`, `ApplicationStatus`, `AllocationStatus`, `PaymentStatus`, `FaultStatus`, `FaultType`, `FaultCategory`, `Severity`, `TaskStatus`, `NoticeStatus`, `SaleSource`, `StockSource`. Each has a `label()` and a Tailwind `color()` so badges are consistent.

---

## 7. Auth, roles and tenancy

### Sign-in / sign-up pages
- `/login` has **three tabs**: **User**, **Distributor**, **Operator**. They all post to the same endpoint with a `login` field (email **or** `user_code`); the tab only changes the labels/help text and where "Register" leads. The *Operator* tab has **no register link** ("ask your company").
- `/register` (user) is built by the skeleton. `/register/distributor` (the detailed company form) is **M1-4**; the route and a stub exist.
- Operators first reach the app via the emailed signed link `/operator/setup/{token}` (M1-4 builds it; skeleton reserves the route).
- After login, redirect by role: admin â†’ `/admin`, distributor â†’ `/company`, operator â†’ `/operator`, user â†’ `/account`.
- A `distributor` whose company is `pending` can log in but is limited to a "waiting for approval" page (`EnsureApproved` middleware).

### Authorization
- `Role` enum on `users.role`. Middleware alias `role:admin,distributor`.
- Helper `auth()->user()->isAdmin()` etc.
- **Policies for every model** with tenant rules baked in (`MachinePolicy::view` â†’ admin, or machine.distributor_id === user's company, or operator assignedâ€¦). Controllers must use `$this->authorize()` / `Gate`; the skeleton's stubs already do.

### Tenancy
- Trait `App\Support\BelongsToDistributor` adds a **global scope** limiting queries to the logged-in user's company (admin = no scope; operator = their company). It auto-fills `distributor_id` on create.
- `Machine` is special: scope = `distributor_id = my company` for company users; admin sees all; the finder and simulator use explicit `Machine::public()` scopes that select only public columns.
- Tests in the skeleton prove a distributor can't read another's machine/product/sale (these become the template for every member's tenancy test).

---

## 8. Route map (all pre-declared as stubs)

Route files live in `routes/modules/` and are loaded by `routes/web.php` â€” **nobody edits `web.php`**.
Naming convention: `{area}.{feature}.{action}` (e.g. `company.machines.index`). Controllers: `App\Modules\<Feature>\Http\Controllers\*Controller`.

| Area | Prefix | Middleware | Pages |
|---|---|---|---|
| Public | `/` | none | `/` finder (M3-1), `/machines/{code}` detail (M3-1), `/report/{code}` fault form (M1-3), `/login`, `/register` |
| User | `/account` | auth, role:user,distributor | dashboard+map (S), `/account/applications` (M2-1), `/account/applications/create?machine=` (M2-1), `/account/faults` (M1-3) |
| Company | `/company` | auth, role:distributor, approved | `dashboard` (S-2 map + M2-2 widgets) Â· `machines` (M1-1) Â· `machines/{m}/stock` (M1-2) Â· `machines/{m}/slots` (M4-1) Â· `products` (M4-1) Â· `operators` (M1-4) Â· `profile` (M1-4) Â· `faults` (M1-3) Â· `restock` notices/tasks (M3-2) Â· `sales` + `sales/import` (M3-3) Â· `analytics` (M3-4) Â· `replenishments` (M4-2) Â· `renewals` (M2-4) Â· `payments` receipts (M2-1) Â· `audit` (M4-3) Â· `settings` + `exports` (M4-4) Â· `notifications` (M2-3) |
| Operator | `/operator` | auth, role:operator | `dashboard` (S, live) Â· `tasks` + `tasks/{t}` (M3-2 mobile page) Â· `faults` (M1-3) Â· `stock` (M1-2) Â· `history` (M4-2) Â· `notifications` (M2-3) |
| Admin | `/admin` | auth, role:admin | `dashboard` (S-2 map + M2-2) Â· `machines` + `machines/create` (M1-1) Â· `companies` (M1-4) Â· `approvals` (M2-1) Â· `allocations` (M1-1/M2-4) Â· `faults` (M1-3) Â· `status` (M2-2) Â· `sales`, `analytics` (M3) Â· `catalog` (M4-1) Â· `audit` (M4-3) Â· `settings` + `exports` (M4-4) Â· `payments` (M2-1) |
| Payment callbacks | `/pay` | none (signed/verified) | `/pay/success`, `/pay/fail`, `/pay/cancel`, `/pay/ipn` (M2-1) |
| Machine API | `/api/v1` | token/key | see Â§14 |

The sidebar (`config/navigation.php`) already lists every item above per role, each pointing to its stub route. Members never edit it; they only replace stub bodies.

---

## 9. Layout and UI kit (the skeleton delivers the look)

`resources/views/layouts/app.blade.php`: collapsible sidebar (bottom tab bar on phones), top bar with **notification bell** (slot filled by M2-3, defaults to a static icon), user menu, flash messages, `@stack('scripts')`.

`resources/views/components/ui/` (all Blade components):
`button`, `card`, `badge` (takes an enum â†’ colour+label), `table` (responsive; turns into stacked cards on phones), `input / select / textarea / label / error`, `modal`, `confirm-dialog`, `pagination`, `empty-state`, `stat-tile`, `filter-bar`, `toast` (Alpine), `stub-banner`.

Rules: Tailwind utility classes only; brand colours defined once in `tailwind.config.js`; every page extends `layouts.app` (or `public`); every list = filter bar + table + pagination + empty-state.

---

## 10. Shared map component (S-2)

`<x-map.preview :machines="$machines" :height="..." />`
- Loads Google Maps JS with `MAPS_KEY`.
- Renders a pin per machine, coloured by operational status/lifecycle (green normal, amber needs restocking, red out of stock, grey offline/suspended, blue available).
- **Hover** â†’ info card (name, address, brand, products + prices; owners/admin additionally see status).
- **Click** â†’ `SIMULATOR_URL/?machine={code}`.
- **Live:** subscribes to the public `machines` channel; on `MachineUpdated` recolours the pin without reload.
- Data comes from `GET /api/public/machines` (public columns only, Â§14).

M1 adds `<x-map.location-picker>` (draggable pin, address search, writes hidden lat/lng inputs). M3 builds the finder page around the preview and adds directions.

---

## 11. Shared service seams (the contracts between members)

All live in `app/Services/`, are bound in the container, and each has a **thin working default written by the skeleton**. The listed owner replaces/extends the body but **must not change the method signatures** without telling the others (open an issue).

| Service | Signature | Owner | Called by | Skeleton default |
|---|---|---|---|---|
| `StockService` | `setQuantity(MachineSlot $s, int $qty, StockSource $src, ?User $by): StockEntry` Â· `adjust(MachineSlot $s, int $delta, StockSource $src, ?User $by)` â€” validates 0..capacity, row-locks, writes `stock_entries`, calls status refresh, broadcasts | **M1** | M1-2 forms/API, purchase (S-3), M3-2 on restock | Full (needed by purchase) |
| `MachineStatusService` | `refresh(Machine $m): OperationalStatus` â€” derives status (REQUIREMENTS Â§5), saves `operational_status`, on change fires `MachineUpdated` + notifications | **M2** | Stock, Sales, purchase, notices, scheduler | Full simple version |
| `NotificationService` | `send(User\|iterable $to, string $type, array $data, bool $email = false)` â€” in-app + optional queued email + broadcast | **M2** | M1-3 faults, M2, M3-2, M2-4 | Writes DB notification only |
| `AuditLogger` | `log(string $action, ?Model $subject = null, array $meta = [])` | skeleton | **everyone**, on every important action | Full (M4 reads it) |
| `RestockSuggester` | `forMachine(Machine $m): Collection` of `[slot, product, current, capacity, suggested]` (capacity âˆ’ current, only slots at/below threshold, else all non-full) | **M3** | M3-2 task creation, M2-2 low-stock reason | Capacity âˆ’ current |
| `ReplenishmentRecorder` | `record(RestockTask $t, array $items, User $operator): Replenishment` â€” writes replenishment(+items) and calls `StockService::setQuantity` per item | **M4** | M3-2 (on task completion) | Full |
| `PaymentGateway` (interface) | `initiate(Payment $p): RedirectUrl` Â· `validate(array $callback): PaymentResult` | **M2** | M2-1, M2-4 | **Fake** (auto-success) |
| `ReceiptService` | `issue(Payment $p): string` (receipt_no `RCT-YYYYMMDD-####`) | **M2** | payment success | Full |
| `OperatorIdGenerator` | `generate(string $fullName): string` â†’ `firstname` + 4 digits, unique | **M1** | M1-4 | Full (tiny) |
| `SettingsService` | `get(string $key, ?int $distributorId)` with fallback company â†’ platform â†’ config default | **M4** | M2-2 (threshold, offline N), M2-4 | Full read-only |

Call-order rule when something changes stock: **StockService â†’ MachineStatusService â†’ events**. Nobody updates `machine_slots.current_qty` or `machines.operational_status` directly.

---

## 12. External API adapters and fakes

`app/Integrations/<Name>/` each contain an **interface**, a **Fake** driver (deterministic, logs to `storage/logs/integrations.log`) and a **Real** driver (written by the owner). `config/vendigo.php` + `.env` choose which one is bound.

| Adapter | Interface | Fake behaviour | Owner of real driver |
|---|---|---|---|
| Maps | (client-side) `<x-map.*>` | none â€” needs `MAPS_KEY`; a plain Leaflet fallback is **not** used | skeleton (preview) / M1 (picker) |
| Directions | `DirectionsProvider::route(origin, dest): Route` (distance, duration, polyline, steps) + `deepLink(dest): url` | returns a straight line + fake ETA | **M3** |
| Mail | Laravel Mail (`MAIL_MAILER=log` writes emails to log) | log mailer | **M2** (Mailtrap Email API) |
| Payment | `PaymentGateway` | redirects to `/pay/fake/{tran}` page with "Pay / Fail" buttons | **M2** (SSLCommerz sandbox) |
| Sheets | `SheetsExporter::export(string $title, array $rows): string` (returns URL) | writes CSV to storage and returns its URL | **M4** |

---

## 13. Real-time design

**Server:** Laravel Reverb on `:8080`; **client:** Echo in `resources/js/echo.js`; events implement `ShouldBroadcast` (queued).

| Event | Channel | Payload | Fired by | Consumed by |
|---|---|---|---|---|
| `MachineUpdated` | public `machines` | machine_id, code, lifecycle, operational_status | `MachineStatusService` | all map pins, finder (M3-1), dashboard (M2-2) |
| `StockChanged` | private `distributor.{id}` | machine_id, slot_code, qty, status | `StockService` | company dashboard, stock page |
| `SaleRecorded` | private `distributor.{id}` and `admin` | sale_id, machine, product, qty, total, at | purchase, sales entry | sales ticker, analytics |
| `RestockNoticeCreated` | private `operator.{id}` (assigned op or all company ops) + `distributor.{id}` | notice, machine, reason | M3-2 / auto | operator page |
| `TaskUpdated` | private `distributor.{id}`, `operator.{id}` | task_id, status | M3-2 | both |
| `FaultUpdated` | private `distributor.{id}`, `operator.{id}`, `admin` | fault_id, status | M1-3 | fault lists |
| `ApplicationUpdated` | private `App.Models.User.{id}` | application_id, status | M2-1 | My applications |
| Notification broadcast | private `App.Models.User.{id}` | Laravel's default | `NotificationService` | bell |

`routes/channels.php` (skeleton) authorises each channel (company id must match user, etc.).
**Fallback:** every live view also polls every 30 s so a dead WebSocket never breaks the demo.

---

## 14. Machine API v1 and the simulator

### Auth
| Caller | Header | Notes |
|---|---|---|
| Real machine | `X-Machine-Token: <token>` | per-machine, stored hashed, shown once on creation (M1-1 can regenerate) |
| Simulator (demo) | `X-Simulator-Key: <SIMULATOR_KEY>` | shared secret from `.env`; **demo shortcut** so tokens never reach the browser; enabled only when `APP_ENV != production` |

Errors: `{ "error": { "code": "out_of_stock", "message": "â€¦" } }`. Throttle 60/min per machine.

### Endpoints
| Method & path | Auth | Purpose | Built by |
|---|---|---|---|
| `GET /api/public/machines` | none | Pins for finder/map: id, code, name, address, lat, lng, brand, lifecycle, status, products `[name, price, in_stock bool]`. **No sales, no quantities** (BR-3) | skeleton |
| `GET /api/v1/machines/{code}` | token/key | Machine + slots (product, price, qty, image) for the simulator display | skeleton |
| `POST /api/v1/machines/{code}/purchase` `{slot_code, quantity=1}` | token/key | **Atomic buy** (below). `201 {sale_id, remaining}` Â· `404 slot` Â· `409 out_of_stock` Â· `423 machine_unavailable` (not active / suspended) | **skeleton** |
| `POST /api/v1/machines/{code}/stock` `{slots:[{slot_code, quantity}]}` | token | Absolute stock report; also counts as heartbeat | **M1-2** (stub returns 501) |
| `POST /api/v1/machines/{code}/heartbeat` | token | Touch `last_reported_at` | skeleton (trivial) |

### Purchase algorithm (the "how our system handles that" moment)
```
DB::transaction:
  machine = Machine::where(code)->lockForUpdate()
  guard: lifecycle == active, else 423
  slot = machine.slots.where(slot_code)->lockForUpdate()        // row lock â†’ concurrency safe
  guard: slot.product active, slot.current_qty >= quantity, else 409
  StockService::adjust(slot, -quantity, StockSource::Sale)       // writes stock_entry
  sale = Sale::create(... source = simulator, price = product.unit_price)
  machine.last_reported_at = now()
AFTER COMMIT:
  MachineStatusService::refresh(machine)   // may flip to needs_restocking/out_of_stock, notify
  event(SaleRecorded), event(StockChanged), event(MachineUpdated)
  AuditLogger::log('sale.recorded', sale)    // light; throttled for simulator source
```

### Simulator (`simulator/`)
- Plain PHP + vanilla JS + Tailwind CDN, no framework, runs with `php -S localhost:8001 -t simulator/public`.
- URL: `/?machine=VND-0007` â†’ fetches `GET /api/v1/machines/VND-0007` (server-side via PHP `curl`, key from `simulator/.env`, so the key never reaches the browser; JS calls its own `/proxy.php` endpoints).
- UI: realistic machine body, slot grid (image, name, price, remaining/sold-out), tap a slot â†’ "Pay with bKash/Card" fake modal (2 s) â†’ dispense animation â†’ "Thank you" receipt. Error states for all API errors.
- Skeleton delivers a **functional** version; M4 polishes it (see PLAN).

---

## 15. Scheduled jobs (declared in `routes/console.php`, bodies owned by feature owners)

| Command | Schedule | Owner | Does |
|---|---|---|---|
| `machines:detect-offline` | every minute | M2-2 | offline detection + one-time notification |
| `authority:remind` | daily 08:00 | M2-4 | 30/7/1-day reminders |
| `authority:check-expiry` | daily 00:05 | M2-4 | suspend expired, unpaid allocations |
| `restock:auto-generate` | every 15 min | M3-2 | create notices/tasks for machines newly in needs_restocking |

Each is created as an empty command that logs "not implemented" so the schedule list is complete.

---

## 16. Seed data (`php artisan migrate:fresh --seed`)

Dev-only logins (documented in README; password for all: `password`):

| Role | Login |
|---|---|
| Admin | `admin@vendigo.test` |
| Distributor PRAN | `pran@vendigo.test` (approved) |
| Distributor Akij | `akij@vendigo.test` (approved) |
| Distributor pending | `newco@vendigo.test` (waiting for approval) |
| Operators | `rahim1234`, `karim5678` (PRAN) Â· `nila4321` (Akij) |
| Users | `user1@vendigo.test`, `user2@vendigo.test` (user2 has a `more_info_requested` application) |

Data: ~30 machines around Dhaka â€” 8 in the Vendigo pool (`available`), 10 PRAN, 8 Akij, 1 `reserved`, 1 `suspended`, 2 `offline`; 6â€“8 slots each with products (PRAN, Akij catalogs), varied quantities (some low, one empty); 30 days of random sales; 5 faults across states; a few audit rows and notifications. Fixed seed so everyone sees the same demo.

---

## 17. Conventions (the team contract)

- **Git:** `main` is protected. Branches `feat/m<member>-<feature>-<short>` (e.g. `feat/m2-offline-detection`). PRs â‰¤ ~400 lines where possible, reviewed by **one other member**, squash-merged. Rebase on `main` daily.
- **CODEOWNERS:** each `app/Modules/<Feature>/**`, `routes/modules/<feature>.php`, `resources/views/modules/<feature>/**`, `tests/Feature/<Feature>/**` maps to its owner. Edits outside your own paths need the other owner's review. Shared folders (`app/Models`, `database/migrations`, `app/Services` signatures, `resources/views/components`, `config`) â†’ skeleton owner reviews.
- **Migrations:** only additive, new file per change, never edit a merged migration. Re-seed freely in dev.
- **Naming:** controllers `PascalCaseController`, routes dotted lower-case, views `kebab-case`, DB snake_case plural.
- **Always:** `authorize()` in controllers, `FormRequest` for validation, `AuditLogger::log()` for important actions (REQUIREMENTS Â§BR-7), queue anything that calls an external API.
- **Style/CI:** `./vendor/bin/pint` and `./vendor/bin/pest` must pass.
- **Definition of Done (per feature):** works at 360 px Â· acceptance bullets from REQUIREMENTS covered by Pest tests Â· tenant-isolation test Â· audit/notification hooks wired Â· stub banner removed Â· demo data covers it Â· short note added to README.
- **Communication:** a change to a seam signature (Â§11) or a table (Â§6) = open an issue tagged `contract`, tag everyone, wait for a thumbs-up.

---

## 18. Skeleton build checklist (the skeleton owner's work, in order)

Each step ends with a commit to `main`. Rough effort: **3â€“5 working days** for one person.

| # | Step | Done when |
|---|---|---|
| S0 âœ… | Repo, Laravel 12, Breeze Blade, Tailwind 3, Pint, Pest (tests run on a separate `vendigo_test` MySQL DB), GitHub Actions, README, CODEOWNERS | 25 tests pass, Pint clean, assets build (CI to be confirmed on first push) |
| S1 âœ… | 21 enums, **all migrations** (10 files, 29 tables incl. Laravel's), 20 models (relations, casts), 17 factories + role states, `SchemaTest` (32 tests) | `migrate:fresh --seed` runs; factories build the whole graph; 57 tests pass |
| S2 | Auth customisation: `role`, 3-tab login (email or user ID), user register, role redirect, `EnsureRole`, `EnsureApproved`, profile edit | Log in as each seeded role â†’ lands on the right area; wrong area â†’ 403 |
| S3 ✅ | `App\Support\BelongsToDistributor` + `TenantScope` on 11 models (Machine, Product, Sale, SalesImportBatch, MachineAllocation, Payment, Fault, RestockNotice, RestockTask, Replenishment, Export); policies in `app/Policies` (Machine, Product, Sale, Fault, RestockTask, Distributor, Payment, shared `TenantPolicy`) | Done: `tests/Feature/Tenancy/TenancyTest.php` is the template for every member's tenancy test. Escape hatches: `withoutTenancy()`, `forCompany($id)`; `Machine::available()` / `visibleOnMap()` are public. Set `distributor_id` explicitly on Machine/Fault/Payment |
| S4 âœ… | Layout, sidebar from `config/navigation.php`, UI kit (`components/ui/*`), stub banner, restyled auth + profile, `/design` living style guide (local only) | Done: design tokens in `tailwind.config.js`; sidebar/topbar/bottom-bar; 22 components. "Every nav item opens a stub" completes with S5 |
| S5 ✅ | 49 stub pages for all 16 features: `routes/modules/<feature>.php` (loaded by `web.php`, uses `App\Support\Areas`), `app/Modules/<Feature>/Http/Controllers/*`, `resources/views/modules/<feature>/*` with a "Not built yet" banner; public pages use `<x-public-layout>`; `/pay/*` is CSRF-exempt | Done: `tests/Feature/Skeleton/StubPagesTest.php` (every page opens for its role, guests redirected, wrong role 403, sidebar links all real). Owners replace the stub bodies and keep these tests green |
| S6 ✅ | Services in `app/Services` (Stock, MachineStatus, Notification, AuditLogger, RestockSuggester, ReplenishmentRecorder, Receipt, OperatorIdGenerator, Settings); adapters in `app/Integrations` (PaymentGateway, DirectionsProvider, SheetsExporter: Fake + unfinished Real each, chosen by `config/vendigo.php` / `.env`); fake payment page `/pay/fake/{tran}`; `MachineUpdated` event; `integrations` log channel | Done: `tests/Feature/Services/ServicesTest.php` (28 tests). Rules: only StockService writes `current_qty`, only MachineStatusService writes `operational_status`; keep signatures; `refresh()` returns null for non-active machines |
| S7 ✅ | Reverb (:8080) + Echo (`resources/js/echo.js`) + 7 broadcast events in `app/Events` (MachineUpdated public; StockChanged, SaleRecorded, RestockNoticeCreated, TaskUpdated, FaultUpdated, ApplicationUpdated private) + channel rules in `routes/channels.php` + notifications also broadcast + `<x-map.preview>` (`resources/js/map.js`, public `GET /api/public/machines`) on the admin, company and account dashboards | Done: `tests/Feature/Realtime/RealtimeTest.php`; verified live in the browser (pin recoloured over WebSocket). `composer dev` now also starts Reverb. Tests use `BROADCAST_CONNECTION=log`. Fire an event from your feature code; never broadcast from views |
| S8 ✅ | Machine API (`public/machines`, show, purchase, heartbeat, stub for stock) + feature tests incl. a concurrency test | Two parallel purchases of last item â†’ one 201, one 409 |
| S9 ✅ | Simulator app (functional version) | Buy in `:8001` â†’ pin changes + company dashboard stock drops live |
| S10 ✅ | Seeders (Â§16), scheduler entries (Â§15) | Fresh seed gives the demo world |
| S11 ✅ | Onboarding: README, 15-min walkthrough for the team, issue tracker with one issue per feature (copied from PLAN) | Teammates can clone and run in < 15 min |

### Skeleton exit gate (do this demo before announcing "go")
1. `migrate:fresh --seed` â†’ `composer dev` starts clean.
2. Log in as admin, PRAN, operator, user; each sees its dashboard with the map.
3. Click every sidebar link as each role â†’ stub page naming its owner, no errors.
4. Open the simulator for a PRAN machine, buy an item â†’ pin colour, PRAN stock number and a bell/ticker update live in another window.
5. Buy the last item from two windows at once â†’ one wins.
6. `pest` and `pint` green in CI.

---

## 19. What the skeleton deliberately does NOT contain

Real feature logic for anything in `app/Modules/*` (only stubs), real Google/SSLCommerz/Mailtrap/Sheets drivers, distributor registration form, operator invites, approvals, task generation, CSV import, analytics queries, audit viewer, settings screens, exports, QR printing, fault workflow. Those are the members' features (see PLAN.md).


## Real-time refresh (added after S7)

Every signed-in page is live. `resources/js/live.js` reads `<meta name="vendigo-channels">` (the user's own channel, `admin` or `distributor.{id}` / `operator.{id}`, and the public `machines` channel), listens for `MachineUpdated`, `StockChanged`, `SaleRecorded`, `FaultUpdated`, `TaskUpdated`, `RestockNoticeCreated`, `ApplicationUpdated` and notifications, then re-fetches the page and swaps every `[data-live]` region (the layout's `<main>` by default) and the bell counter. The map card carries `data-no-live` because it updates itself; a region is never swapped while the user is typing inside it. The "Live" pill in the top bar shows the socket is connected.

For a feature to appear live you only have to dispatch its event after the change (the events already exist in `app/Events`). Pages need no extra code.
