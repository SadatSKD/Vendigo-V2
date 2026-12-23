# Vendigo — Revised Functional Requirements (v2)

> Replaces `source/Group_1_Assignment_01_Functional_Requirements_Revised.pdf`.
> Sources merged: **Project Storyline** (Dec 10, authoritative), **handwritten skeleton plan**, **original assignment**.
> Companion docs: [SKELETON.md](SKELETON.md) (what we build first) · [PLAN.md](PLAN.md) (who builds what).

---

## 1. What Vendigo is

Vendigo is a **multi-company platform**. Vendigo (the company) owns vending machines across the country and **leases the right to run them** to companies like PRAN or Akij. Each company stocks its machines and employs operators to refill and repair them. The public can find machines on a map and report problems.

It is **not** a single-merchant tool (that was the old assignment's framing — see §2).

University-demo extra: a **separate vending-machine simulator** (own port) lets us buy from a machine and watch the platform react in real time.

---

## 2. Conflicts found in the source documents, and the decision taken

Please skim this table first. If you disagree with a decision, change it **now**, before the skeleton is built.

| # | Topic | Old assignment said | Storyline / sketch said | **Decision (used everywhere)** |
|---|---|---|---|---|
| C1 | Who is the "customer" | One *merchant* with employees | Vendigo platform + many companies | **Multi-tenant platform.** "Merchant" = **Distributor (company)**. |
| C2 | Role meanings | Administrator = merchant owner; Operator = office manager; Distributor = field staff | Admin = Vendigo; Distributor = company; Operator = company's field employee | **Storyline wins.** Roles: `admin`, `distributor`, `operator`, `user`. |
| C3 | How someone becomes a distributor | Merchant registration | (a) sketch: sign up as Distributor with a detailed form, admin approves. (b) storyline: a user requests a machine, gets approved, pays, *becomes* a distributor | **Both, one model.** (a) creates a company account in `pending`; admin approves. (b) A *machine application* is approved by admin, paid by SSLCommerz, and then the machine is allocated. A user who gets a first machine is promoted to `distributor` (company profile is taken from the application form). |
| C4 | "A normal user owns machines" (sketch) | — | Storyline: user becomes a distributor once approved | **Users never own machines.** They have a "My applications" page. Ownership/stock/sales pages exist only for distributors. |
| C5 | Who creates employees | Administrator creates employees | Distributor creates operators; operators cannot self-register | **Distributor creates operators.** ID = `firstname` + 4 random digits, emailed on button click. |
| C6 | Operator vs Distributor sign-up | Same register page | Sign-in page has User / Distributor / Operator options | Sign-in page has **three tabs**. *Operator tab = login only* (no sign-up). |
| C7 | "Nodemailer API" (sketch) | Mailtrap | Nodemailer is a **Node.js** library; our stack is Laravel | Use **Laravel Mail** over **Mailtrap Email API**. Same effect, one provider. |
| C8 | Who assigns / closes faults | Operator assigns and closes | Operators fix small faults; Vendigo fixes hardware faults; anyone can report by QR | Distributor (or operator) handles **minor** faults. **Hardware** faults are escalated to Vendigo admin. Reporter may be a **guest** (QR). See M1-3. |
| C9 | Sales visibility | Operators see sales | "People see products and prices, not sales" | Public sees **products + prices + in-stock yes/no** only. Sales are visible to the owning distributor and admin. |
| C10 | Machine "Notice" button (sketch) | not covered | Owner presses it → operator notified live | New feature **Restock Notice** (M3-2). Also auto-created from low stock. |
| C11 | Real-time buying + simulator | not covered | sketch p.4 | New **SIM** requirements (§7). Skeleton owner builds the base. |
| C12 | Scale | "5–50 machines per operator" | "all over the country", many pins | Demo scale: **~20–40 machines, 2–3 companies**. No performance claims beyond that. |
| C13 | "Twilio SendGrid" | one API | storyline lists *Twilio SendGrid* for M2 | **Replaced by the Mailtrap Email API.** (Twilio SMS is not used.) Payment (SSLCommerz) is M2's second API. |
| C14 | Distributor's own warehouse stock (sketch: "distributor stock updates") | — | — | **Out of scope.** The restock task's "collected" step stands in for it. |

---

## 3. Roles and what each can do

| Role | Who | Sees | Can do |
|---|---|---|---|
| **Guest** | anyone | Public finder: pins, products, prices, in-stock | Report a fault (QR page), register, log in |
| **User** | general public | Finder + "My applications" | Apply for a machine (one application per machine, many machines allowed), pay after approval, report faults |
| **Distributor** | company | Only **its own** machines, stock, sales, operators, faults, tasks | Manage products & slots, operators, restock tasks, "Notice", renew authority, export |
| **Operator** | company employee (one company) | Only **assigned** machines & tasks | Do restock tasks, navigate to machine, fix/resolve minor faults, escalate |
| **Admin** | Vendigo staff | Everything | Approve/reject/request-info, allocate machines, hardware faults, suspend/reinstate, platform settings, audit log |

Detailed access matrix (✔ = allowed, own = only own company's data):

| Capability | Guest | User | Repl. | Oper. | Admin |
|---|:-:|:-:|:-:|:-:|:-:|
| View public finder / map | ✔ | ✔ | ✔ | ✔ | ✔ |
| Report fault (QR or web) | ✔ | ✔ | ✔ | ✔ | ✔ |
| Apply for a machine | | ✔ | ✔ | | |
| Approve / reject applications | | | | | ✔ |
| Add / edit machines (inventory) | | | | | ✔ |
| Product catalog, slots, thresholds | | | own | | ✔ |
| Stock entry (manual) | | | own | own | ✔ |
| Restock notice / tasks | | | own | own (assigned) | ✔ |
| Sales entry / CSV / analytics | | | own | | ✔ (all) |
| Create operators | | | own | | |
| Handle minor faults | | | own | own | ✔ |
| Handle hardware faults | | | | | ✔ |
| Audit log | | | own (read) | | ✔ (all) |
| Platform settings, suspension | | | | | ✔ |

---

## 4. Business rules (apply everywhere)

| ID | Rule |
|---|---|
| BR-1 | **Vendigo always owns the machines.** A distributor holds an *allocation* (right to operate), never ownership. |
| BR-2 | **Tenant isolation.** A company sees only its own data. Enforced in code (global scope + policies), not just hidden in the UI. |
| BR-3 | The public sees **products and prices**, never sales or exact stock. |
| BR-4 | **A machine starts working only after payment is confirmed.** Until the payment is `paid`, the machine is `reserved` and the purchase API refuses. |
| BR-5 | Authority is time-limited. Not renewed by the due date → machine is **suspended** automatically. Admin can also suspend/reinstate manually. A suspended machine does not sell. |
| BR-6 | **Every payment saves a receipt** (receipt number, amount, method, time, payer). |
| BR-7 | **Important actions are written to the audit log** (see M4-3 for the list). |
| BR-8 | One application ↔ one machine. A user may have many applications, never two active ones for the same machine. |
| BR-9 | Operators cannot self-register. They belong to exactly one distributor. |
| BR-10 | Stock never goes below 0 and never above slot capacity. Concurrent purchases of the last item: exactly one wins. |
| BR-11 | Anyone can report a fault by scanning the machine's QR code; guest reports are rate-limited. |
| BR-12 | Every page is mobile-friendly (Tailwind, mobile-first). |

---

## 5. Shared vocabulary

**Machine lifecycle** (admin/payment driven, stored): `available` → `reserved` → `active` → `suspended` → back to `active`, or `retired`.

**Operational status** (derived, only meaningful when `active`). Priority top-down, first match wins:

1. `offline` — no report for more than N hours
2. `out_of_stock` — every configured slot is at 0
3. `needs_restocking` — any slot at/below its low-stock threshold, or an open restock notice
4. `normal`

**Low-stock threshold** (absolute units) resolved as: slot override → machine override → company default → platform default (3).

**Application status:** `submitted` → (`more_info_requested` ↔ `submitted`) → `approved` → `paid` ✔ or `rejected` / `cancelled`.

**Fault status:** `reported` → `assigned` → `resolved` → `closed`, plus `escalated` (waiting for Vendigo). **Fault type → default category:** `jam`, `display`, `other` → *minor*; `payment_terminal`, `motor`, `power`, `connectivity`, `damage` → *hardware* (auto-escalated).

**Restock task:** `pending` → `in_progress` (items collected) → `completed` / `cancelled`.

---

## 6. Functional requirements

Format: **ID — Name** · Actor · What it does · *Acceptance (testable)*.
`S-*` = built by the skeleton owner before the team starts. `Mn-k` = member *n*'s *k*-th feature.

### 6.0 Common (skeleton, S-*)

- **S-1 Auth, roles, profile** · all
  Register (user), login/logout, login by email **or** user ID, role-based access, edit own profile & password.
  *A guest hitting `/admin` is redirected to login; an operator hitting `/admin` gets 403; a distributor cannot open another company's machine URL (404).*
- **S-2 Map preview component** · all
  Reusable map showing all machine pins; hover = machine info card; click = opens the demo vending machine (simulator). Shown on every role's dashboard.
- **S-3 Machine API + purchase** · simulator/machines
  Token-authenticated endpoints; `purchase` is atomic and broadcasts.
- **S-4 Vending-machine simulator** · demo
  Separate app on its own port. See §7.
- **S-5 Real-time plumbing** · all
  Reverb + Echo, channel authorisation, event classes.
- **S-6 UI kit & layout** · all
  Sidebar per role, notification bell slot, badges, tables, modals, flash messages.
- **S-7 Audit logger helper** · all — `AuditLogger::log()` (viewer is M4-3).

### 6.1 Member 1 — Network & access: machines, stock, faults, company

**M1-1 Machine inventory, location and allocation** · Admin (create/edit), Distributor (view own)
- Admin adds/edits/retires machines: code (auto `VND-0001`), name, model, address, contact person/phone, and **location chosen on a Google Map** (click or drag pin; lat/lng stored; address search).
- Admin sees all machines (filter by lifecycle/owner); machines not allocated form the **available pool**.
- Distributor sees "My machines" (separate page from admin list).
- Admin **allocates** a machine to a distributor manually (outside the application flow) → creates an allocation; machine becomes `reserved` until paid (or `active` immediately if admin marks fee waived — demo shortcut).
- Admin can regenerate a machine's API token (shown once).
*Acceptance: pin saved at the clicked coordinates; a distributor's "My machines" never lists another company's machine; a retired machine disappears from the finder.*

**M1-2 Stock entry (API and manual)** · Distributor, Operator, Machine
- Manual form: choose machine → shows slots → enter current quantity per slot → saves a `stock_entry` with timestamp and user.
- API: `POST /api/v1/machines/{code}/stock` with machine token sets absolute quantities (this also counts as a machine report).
- History list per machine (who/when/source/before→after).
- Quantity validated `0 ≤ qty ≤ capacity`.
- After every change calls `MachineStatusService::refresh()` and broadcasts.
*Acceptance: invalid quantity rejected with a message; API call without/with wrong token returns 401; stock history shows source `manual` or `api`.*

**M1-3 Fault reporting (incl. QR) and escalation** · Guest/any, Distributor, Operator, Admin
- Each machine has a **QR code** (printable page for admin/distributor) linking to a public report form `/report/{code}`: fault type, severity, description, optional contact (guest) — throttled.
- Logged-in users report from the dashboard.
- Routing: *minor* → owning distributor's queue; *hardware* → auto-escalated to admin queue.
- Workflow: Reported → **Assigned** (distributor picks an operator) → **Resolved** (operator adds resolution notes) → **Closed** (distributor/admin). Operator may **Escalate** any fault to Vendigo; admin resolves and closes escalated faults.
- Notifies via `NotificationService` on report, assignment, escalation (M2-3 delivers).
*Acceptance: a guest scan creates a fault without login; a hardware-type fault shows in the admin queue and not in any operator's list; invalid transitions (e.g. close before resolve) are refused.*

**M1-4 Company and operator management** · Distributor, Admin
- **Distributor registration form** (detailed but short): company/brand name, trade licence no., TIN/BIN, address, contact person, phone, email, logo → creates `distributors.status = pending` (approval inbox is M2-1).
- Company profile page (edit).
- **Operators page:** list + "Add operator" form (name, email, phone). On save a **user ID** is generated = *first name (lowercase, letters only)* + *4 random digits*, unique. A separate **"Send invite"** button emails the user ID and a signed set-password link (valid 48 h). Operator sets password, then sees his dashboard. Resend / deactivate / reactivate / assign operator to machines.
- Admin can list all companies, view/suspend a company.
*Acceptance: IDs look like `rahim4821`; a duplicate is re-rolled; the invite email is sent only when the button is pressed; an operator cannot log in before setting a password; a deactivated operator cannot log in.*

### 6.2 Member 2 — Applications, payment, status, notifications, renewal

**M2-1 Machine application, approval and online payment** · User/Distributor, Admin
- Applicant picks an **available** machine on the map and submits business details (business name, type, licence, address, phone, why) → one application per machine (BR-8).
- Admin **approval inbox** (also lists pending distributor *accounts* from M1-4): Approve · Reject (reason) · Request more info (applicant edits and resubmits).
- After approval the applicant sees **Pay now** → **SSLCommerz** (bKash/card; sandbox for demo) → success/fail/cancel callbacks + IPN **validated server-side** (idempotent).
- On confirmed payment: payment `paid`, **receipt** generated (viewable/printable), allocation created, machine `reserved → active`, applicant promoted to `distributor` if still a user.
- Applicant gets live status on "My applications".
*Acceptance: duplicate application for same machine blocked; payment callback replayed twice creates one receipt; machine does not accept purchases before payment is confirmed (BR-4); a failed payment leaves the application `approved` and payable again.*

**M2-2 Machine status, low-stock and offline detection** · system, Distributor, Admin, Operator
- `MachineStatusService` computes operational status (§5). Called after every stock/sale/report/notice change.
- Dashboard: live list/grid with **filters** (status, company) and auto-refresh via real-time events (polling fallback 30 s).
- Low-stock flagged with the reason (which slot, how many left).
- Scheduler `machines:detect-offline` (every minute): `last_reported_at` older than N hours (company/platform setting) → `offline`, notification once per transition.
- Dashboard widgets: counts by status.
*Acceptance: set last report 25 h ago → machine shows Offline within a minute and one notification is sent (not repeated every minute); a purchase flips Normal → Needs Restocking live on the open dashboard without refresh.*

**M2-3 Notifications** · all logged-in
- `NotificationService::send()` creates an **in-app** notification (Laravel database channel + broadcast) and optionally an **email** (Mailtrap Email API, queued).
- Types: low stock, offline, fault reported/assigned/escalated, restock notice, application decision, payment received, renewal reminder, suspension, operator invite (invite itself is a direct mail from M1-4).
- Bell with unread count (live), inbox page with read/unread, mark read / mark all read.
- User-level email on/off per type (optional if time).
*Acceptance: bell count increments without refresh; email appears in Mailtrap activity/ mail log; failed email does not break the request (queued + retried).*

**M2-4 Authority renewal and suspension** · Distributor, Admin, system
- Each allocation has `valid_until` (period from platform setting, default 365 days).
- Reminders at 30/7/1 days (in-app + email).
- Renew = pay renewal fee via SSLCommerz (same payment code as M2-1) → `valid_until` extended, receipt issued.
- Unpaid after expiry → scheduler **suspends** the machine (lifecycle `suspended`; purchases refused; finder shows "out of service").
- Admin can suspend/reinstate any allocation with a reason; all logged.
*Acceptance: time-travel test — set `valid_until` to yesterday and run `authority:check-expiry` → machine suspended, purchase API returns 423; renewal payment reactivates it.*

### 6.3 Member 3 — Finder, restock tasks, sales, analytics

**M3-1 Public machine finder** · everyone (no login)
- Full-page map (reuses the S-2 component) + list; search by place/product/brand; filter by status "available to buy from" and by brand.
- Pin hover = machine info (name, address, brand, products + prices, in-stock, open/closed-for-service). Click pin → detail panel with **"Get directions"** (Google Directions from the visitor's location or typed origin) and **"Open demo machine"**.
- Shows only public data (BR-3). Suspended/reserved/offline machines are shown as unavailable.
*Acceptance: guest can use it; response contains no sales or exact stock numbers; directions render a route and distance/time.*

**M3-2 Restock tasks and operator mobile page** · Distributor, Operator
- **Restock Notice** button (distributor, on a machine) and auto-trigger from low stock → creates a notice → operator is notified **in real time** (toast + list).
- Task generation: for a machine → list of items with **suggested quantities** (capacity − current, per slot) from `RestockSuggester`; distributor can edit and **assign to an operator**.
- **Operator mobile page** (phone-first): today's tasks, per-task checklist of items to **collect** (→ `in_progress`) and then **restock** (enter actual qty), big **Navigate** button (Google Directions/Maps deep link to the machine).
- Completing a task writes a `replenishment` (M4-2 shows history), updates slot quantities (via `StockService`), closes the notice, refreshes status, notifies the distributor.
*Acceptance: pressing Notice shows the task on the operator's open phone page within ~2 s; completing the checklist raises slot quantities and the machine returns to Normal; an operator never sees another operator's/company's tasks.*

**M3-3 Sales data entry (manual and CSV)** · Distributor, Admin
- Manual entry: machine, product/slot, quantity, price (default from catalog), date-time.
- CSV import: template download, upload, **row-level validation** (unknown machine/product, bad numbers, future date), error report downloadable, valid rows imported in one batch (all-or-nothing option off by default).
- Simulator purchases are also `sales` (source `simulator`) — shown in the same list.
*Acceptance: a CSV with 10 rows (2 invalid) imports 8 and reports the 2 with row numbers and reasons; imported rows are scoped to the importing company's machines only.*

**M3-4 Sales analytics** · Distributor (own), Admin (all)
- Top 10 machines by revenue and top 10 products by volume; date-range selector; revenue-over-time line; totals; live "latest sales" ticker driven by `SaleRecorded`.
*Acceptance: numbers match seeded data; changing the range updates results; a company never sees another company's totals.*

### 6.4 Member 4 — Catalog, history, audit, settings & export

**M4-1 Product catalog and slot setup** · Distributor, Admin
- Distributor manages **its own** products: name, brand, category, SKU, unit price, image, active flag.
- **Slot setup** per machine: slot code (A1, A2…), assigned product, capacity, optional low-stock threshold override. Changing a product price updates the finder immediately. Deactivating a product with stock warns.
- Used by stock entry, sales entry, restock suggestions, analytics and the simulator.
*Acceptance: duplicate slot code rejected; capacity ≥ current qty enforced; products of other companies cannot be assigned.*

**M4-2 Replenishment history** · Distributor, Admin, Operator (own)
- Log of each completed replenishment: time, machine, operator, items with qty before/added/after. Search & filter by machine, person, date range. Detail view; CSV download of the filtered list.
*Acceptance: completing a restock task (M3-2) adds exactly one entry; filters combine.*

**M4-3 Activity audit log** · Admin (all), Distributor (own company, read-only)
- Viewer for `audit_logs` written by `AuditLogger` (S-7): logins/failed logins, machine create/edit/allocate, application decisions, payments, stock & sales imports, task completion, fault status changes, permission/settings changes, suspension/reinstatement, exports.
- Search/filter by user, action type, date range, subject; pagination; detail drawer shows before/after meta.
*Acceptance: each listed action produces one row with user, action, subject, timestamp, IP; the log is read-only (no edit/delete).*

**M4-4 Settings and data export** · Admin (platform), Distributor (company)
- **Platform settings (admin):** application fee, renewal fee, authority period days, default low-stock threshold, default offline hours N.
- **Company settings (distributor):** business info, low-stock default, offline hours N.
- **Export** machines, stock, sales, faults → **CSV download** or **Google Sheets** (creates a sheet in the app's Drive via Google Sheets API and returns the link). Scoped to the tenant.
*Acceptance: changing offline-hours N changes detection for that company; export contains only the exporter's own data; Sheets export returns a working link.*

---

## 7. Real-time buying simulation (SIM-*)

| ID | Requirement |
|---|---|
| SIM-1 | A **separate app on another port** (default `:8001`) renders a realistic vending-machine UI for one machine: slot grid with product image, name, price, sold-out state. |
| SIM-2 | The finder/dashboard map (S-2) pins link to `…:8001/?machine=VND-0007`. |
| SIM-3 | Buying = pick slot → simulated payment (card/bKash animation, 2 s) → dispense animation → receipt. The simulator calls the **purchase API**; it holds no business logic. |
| SIM-4 | Platform side: purchase is **atomic** (row lock): decrement slot, create `sale`, create `stock_entry`, touch `last_reported_at`, refresh status, write audit/ledger, **broadcast**. |
| SIM-5 | Live reactions visible in the main app **without reload**: pin colour changes, distributor stock numbers drop, sales ticker/analytics tick up, low-stock turns the machine to Needs Restocking, notification bell + operator notice fire. |
| SIM-6 | Refusals handled and shown in the simulator: sold out, machine suspended/reserved/offline, invalid slot. |
| SIM-7 | Race demo: two browser windows buy the **last** item; exactly one succeeds, the other sees "Sold out". |

---

## 8. External APIs

| API | Owner | Used in | Purpose |
|---|---|---|---|
| Google Maps JS | M1 (picker) · skeleton (preview) | M1-1, S-2, M3-1 | Pick/store location; show pins |
| Mailtrap (SMTP) + SSLCommerz | M2 | M2-3, M2-1, M2-4 | Email notifications; online payment |
| Google Directions | M3 | M3-1, M3-2 | Route to a machine / "Navigate" |
| Google Sheets | M4 | M4-4 | Export to a Google Sheet |

Every external API sits behind an interface with a **fake driver** so nobody is blocked by missing keys (see SKELETON.md §12).

---

## 9. Non-functional requirements

- **Stack:** PHP 8.2+, Laravel 12 (the assignment said 11, but every 11.x release has open security advisories and is end-of-life; 12 is the same architecture — mention this in the report), Blade + Tailwind CSS 3, MySQL 8, Eloquent. Real-time via Laravel Reverb. Deploy target: Laravel Forge.
- **Mobile-first:** every page works at 360 px width.
- **Security:** CSRF, policies on every model, tenant scope on every tenant table, hashed machine tokens, signed invite/pay URLs, rate-limits on public/guest endpoints, no secrets in git.
- **Reliability:** emails and exports run on the queue; payment callbacks idempotent.
- **Usability:** every list has search/filter + empty state; every destructive action asks to confirm.
- **Testing:** each feature ships with feature tests for its acceptance bullets.

## 10. Out of scope

Real hardware integration, warehouse inventory, refunds, multi-currency (BDT only), SMS (Twilio), native mobile apps, multi-language.

## 11. Open questions for the team (defaults already assumed)

1. Application/renewal fee amounts (default **BDT 5,000 / year**, editable in platform settings).
2. Should admin be able to waive the fee for the demo? (assumed **yes**, a flag on allocation).
3. SSLCommerz sandbox credentials — who registers? (assumed **M2**).
4. Which city is the demo data placed in? (assumed **Dhaka**).
