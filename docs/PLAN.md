# Vendigo — Team Plan

> Who builds what, in what order, and how we avoid stepping on each other.
> Read first: [REQUIREMENTS.md](REQUIREMENTS.md) (what) → [SKELETON.md](SKELETON.md) (the shared base) → this file (who/when).
> Feature IDs (`M1-1`, `S-3`, `SIM-5`…) refer to REQUIREMENTS.md §6–7.

---

## 1. The idea in 60 seconds

1. **One person (skeleton owner) builds the skeleton first** — about 3–5 days. Nobody else writes feature code during this time (see §4 for what the others do meanwhile).
2. After the skeleton is merged, **each member owns four features**, each in its own folder, with its own route file, views and tests. Stub pages already exist, so you replace a stub rather than create structure.
3. Features talk to each other only through the **service seams** in SKELETON.md §11, which already work in a basic form.
4. We do a **joint integration week**, then rehearse the **demo script** (§9).

---

## 2. Team and ownership

> Member numbers follow the SL order on the assignment cover. **Confirm names ↔ numbers** (the skeleton owner is whoever builds the skeleton; in this plan: you).

| # | Member | ID | Features | External API | Folders you own |
|---|---|---|---|---|---|
| 1 | Eeshan Ehsanur Rahman | 23101212 | M1-1 Machine inventory, location & allocation · M1-2 Stock entry · M1-3 Fault reporting (QR) & escalation · M1-4 Company & operator management | **Google Maps** | `Machines`, `Stock`, `Faults`, `Company` |
| 2 | Syed Mehbub Monjur | 22301033 | M2-1 Application, approval & payment · M2-2 Machine status / low-stock / offline · M2-3 Notifications · M2-4 Authority renewal & suspension | **SendGrid + SSLCommerz** | `Applications`, `Status`, `Notifications`, `Authority` |
| 3 | Sadat Hossain | 22201314 | M3-1 Public machine finder · M3-2 Restock tasks & operator mobile page · M3-3 Sales data entry · M3-4 Analytics | **Google Directions** | `Finder`, `Restock`, `Sales`, `Analytics` |
| 4 | Sadman Kawsar Fardin | 22299039 | M4-1 Product catalog & slots · M4-2 Replenishment history · M4-3 Audit log · M4-4 Settings & export · **+ simulator polish (SIM-3/6)** | **Google Sheets** | `Catalog`, `Replenishments`, `Audit`, `Settings`, `simulator/` UI |
| ★ | Skeleton owner (you) | — | S-1 … S-7, SIM-1/2/4/5/7 base | Google Maps (preview) | everything in SKELETON.md §18 |

**Balance note.** Member 2 carries the heaviest load (payments + status engine + notifications + renewals). Mitigations already in the plan: the skeleton ships the fake payment gateway, the status service (simple version), the notification service (DB only) and the scheduler entries; M2 should do M2-2 → M2-3 first (everyone depends on them), then M2-1 → M2-4. Member 4 has the lightest load, so M4 takes the simulator polish and helps M2 with receipts/printing and renewal-reminder emails once M4's own features are done.

---

## 3. Working agreement (short)

1. **Only edit your own folders** (CODEOWNERS enforces it). Need a change elsewhere? Open an issue or ask the owner.
2. **Don't change a seam signature or a table** without an issue tagged `contract` and everyone's 👍. Additive migrations are fine (new file, never edit an old one).
3. **Use the seams** (`StockService`, `NotificationService`, `AuditLogger`, …) — never write `current_qty` or `operational_status` directly.
4. **Develop with fake drivers**; switch to the real API only when your feature works. Never commit keys.
5. **Branch per task** `feat/m<n>-<short>`, PR → one reviewer from the team → squash merge. Rebase daily.
6. **Every PR** has: tenant test, the acceptance bullets as Pest tests, 360 px check, audit/notification hooks (if relevant), stub banner removed.
7. **Daily 10-minute stand-up** (what I did, what I'll do, what blocks me) in the group chat.
8. **Friday merge freeze for 1 hour** → everyone pulls `main`, runs `migrate:fresh --seed`, clicks through. Broken `main` is fixed before anything else.

---

## 4. Timeline

> No hard dates were given, so this is in **working days from the day you start the skeleton**. Stretch or squeeze to your submission/demo date; keep the order and the integration week.

| Phase | Days | Who | Output |
|---|---|---|---|
| **P0 Skeleton** | D1–D5 | Skeleton owner builds SKELETON.md §18 (S0–S11). | Skeleton exit gate passed (SKELETON §18) |
| **P0b Prep (parallel to P0)** | D1–D5 | Members 1–4, **no feature code** | See below |
| **P1 Foundations of features** | D6–D10 | All four, in parallel | "Core first" items below |
| **P2 Complete features** | D11–D16 | All four | Remaining items; tests; mobile check |
| **P3 Integration** | D17–D20 | All | Cross-feature flows, bug-bash, seeded demo |
| **P4 Polish & demo prep** | D21–D23 | All | Demo script rehearsed ×3, slides/report, README |

**P0b — what members do while the skeleton is being built**
- Install tools: PHP 8.2+, Composer, Node 20+, MySQL 8, Git; read the 3 docs.
- **Create your API account/keys** (own keys, local `.env` only): M1 Google Maps key; M2 SendGrid API key (+ verified sender) and SSLCommerz sandbox account; M3 Google Directions (same Cloud project as Maps is fine; enable the Directions API); M4 Google Cloud service account for Sheets.
- Sketch **wireframes** (paper or Figma, phone first) for each of your four pages; post in chat.
- Write your feature's **test list** from REQUIREMENTS acceptance bullets.
- Read-only task: study the schema in SKELETON §6 and note any column you think is missing → raise **now**, not in week 3.

**Gates**
- **G0 (end of P0):** skeleton exit gate passed, tagged `v0-skeleton`.
- **G1 (end of P1):** each member's "core first" demo works with fake drivers.
- **G2 (end of P2):** all 16 features complete, stub banners gone.
- **G3 (end of P3):** full demo script (§9) runs without touching code.

---

## 5. Member workplans

Each list is ordered. **Core first** = what other people need soonest. Tick items as you finish.

### Member 1 — Network & access (Google Maps)

**Provides to others:** machines exist with real locations; `StockService` full UI/API; fault queue; operators exist.
**Needs from others:** `NotificationService` (M2) for fault notices; product/slot data (M4) for stock forms; `AuditLogger` (skeleton).

**Core first (P1)**
- [ ] M1-1 Admin machine create/edit with **Google Maps location picker** (`<x-map.location-picker>`); auto code; save lat/lng; retire machine.
- [ ] M1-1 Admin machines list (filters lifecycle/owner), "My machines" page for replenisher, **allocation** form.
- [ ] M1-4 **Replenisher registration form** → pending company (hand-off to M2-1's approval inbox).
- [ ] M1-4 Operators page: list, **Add operator**, `OperatorIdGenerator` check, **Send invite** (SendGrid via `MAIL_MAILER`), signed set-password page, deactivate/reactivate.

**Complete (P2)**
- [ ] M1-2 Manual stock form (slots of a machine), stock history, validation; machine-token **stock API** (replace the 501 stub), token regenerate in M1-1.
- [ ] M1-3 Public QR page `/report/{code}` + printable QR sheet; fault form for logged-in users; routing minor/hardware.
- [ ] M1-3 Fault workflow: assign (replenisher) → resolve (notes) → close; operator escalate; admin hardware queue; notifications at each step.
- [ ] M1-4 Company profile edit; admin companies list + suspend company.
- [ ] Pest tests, tenancy tests, 360 px review.

**Done when:** pin saved at clicked coordinates · `rahim4821`-style IDs, invite only on click · guest QR report works and hardware faults land in admin queue only · stock API 401 without token · invalid transitions refused.
**Demo moment:** scan QR → fault appears live; add operator → email arrives.

---

### Member 2 — Applications, payment, status, notifications, renewal (SendGrid + SSLCommerz)

**Provides to others (most depended-on person — do these first):** `MachineStatusService` real logic, `NotificationService`, `PaymentGateway`, offline detection.
**Needs from others:** machines (M1-1) to apply for; settings (M4-4) for N hours/fees (skeleton `SettingsService` default is enough to start).

**Core first (P1)**
- [ ] M2-2 `MachineStatusService` real rules (REQUIREMENTS §5) with unit tests on every branch and threshold resolution.
- [ ] M2-3 `NotificationService` full: DB + broadcast + queued SendGrid email; bell with live unread count; inbox page, mark read.
- [ ] M2-2 Status dashboard with filters + live update; `machines:detect-offline` scheduler (one notification per transition).
- [ ] M2-1 Application form (map pick of an available machine), "My applications" with live status.

**Complete (P2)**
- [ ] M2-1 Admin **approval inbox** (applications + pending replenisher accounts from M1-4): approve / reject / request more info; applicant resubmits.
- [ ] M2-1 **SSLCommerz sandbox**: init → redirect → success/fail/cancel + IPN server-side validation, idempotent; receipt page (printable); machine `reserved → active`; promote user to replenisher.
- [ ] M2-4 Allocation validity, reminders (30/7/1 d), renewal payment (reuse M2-1 code), `authority:check-expiry` → suspend; admin suspend/reinstate with reason; purchase API refuses suspended machines (423).
- [ ] M2-3 Wire notification types from other features (low stock, offline, fault, notice, application, payment, renewal, suspension) — agree payload shapes with owners.
- [ ] Tests, replayed-callback test, tenancy tests, 360 px.

**Done when:** replaying a payment callback makes one receipt · purchase before payment is refused · machine at 25 h without report goes Offline once and one email is sent · bell increments live · expired allocation suspends the machine.
**Demo moment:** apply → approve → pay → machine turns green on the map; later, expire it → turns grey.

---

### Member 3 — Finder, restock, sales, analytics (Google Directions)

**Provides to others:** `RestockSuggester`; restock flow that ends in `ReplenishmentRecorder` (M4); the public face of the product.
**Needs from others:** `NotificationService` (M2) for notices; `ReplenishmentRecorder` (M4, default exists); slots/products (M4-1) for suggestions; machine data (M1).

**Core first (P1)**
- [ ] M3-1 Public finder page: map + list + search/filter; hover info; detail panel with products & prices (public API only).
- [ ] M3-2 **Restock Notice** button (company machine page) + manual/auto notice → real-time operator toast.
- [ ] M3-2 Task creation using `RestockSuggester`, editable quantities, assign to operator.

**Complete (P2)**
- [ ] M3-1 **Directions**: route from visitor to machine (real driver + fake), distance/ETA, "Open demo machine".
- [ ] M3-2 **Operator mobile page**: today's tasks, collect checklist → restock with actual qty, big **Navigate** button; completion → `ReplenishmentRecorder` + close notice + notify replenisher. `restock:auto-generate` scheduler.
- [ ] M3-3 Manual sales entry; **CSV import** with template, row validation, error report, batch record.
- [ ] M3-4 Analytics: top 10 machines by revenue, top 10 products by volume, date range, trend line, live sales ticker (`SaleRecorded`).
- [ ] Tests (CSV edge cases: bad numbers, unknown machine, other company's machine), tenancy tests, 360 px (operator page especially).

**Done when:** guest can use finder without login and sees no sales/exact stock · notice appears on operator phone page ≤ 2 s · completing checklist returns machine to Normal and adds one replenishment · 10-row CSV (2 bad) imports 8 with a 2-row error report.
**Demo moment:** press Notice → operator's phone page lights up → Navigate → complete → pin turns green.

---

### Member 4 — Catalog, history, audit, settings/export (Google Sheets) + simulator polish

**Provides to others:** products & slots (the data everything else needs — do M4-1 first); `ReplenishmentRecorder` hardening; `SettingsService` UI; audit viewer.
**Needs from others:** operators/replenishments data (M3-2) for history; everyone calls `AuditLogger` (already works).

**Core first (P1)**
- [ ] M4-1 Product catalog CRUD (company-scoped), images, price edit; **slot setup per machine** (slot code, product, capacity, threshold override) with validation rules.
- [ ] M4-3 Audit log viewer: table with search/filter (user, action, date), detail drawer — works as soon as others start logging.
- [ ] M4-4 Platform settings (admin) and company settings (replenisher) forms writing `settings`; verify `SettingsService` fallbacks.

**Complete (P2)**
- [ ] M4-2 Replenishment history: list + filters (machine, person, date) + detail + CSV download; harden `ReplenishmentRecorder` with tests.
- [ ] M4-4 **Export** machines/stock/sales/faults → CSV (queued) and **Google Sheets** (service account, real driver + fake); `exports` history page; tenant-scoped.
- [ ] M4-3 Make sure the full list of audited actions (REQUIREMENTS M4-3) has a row; add missing `AuditLogger::log` calls with owners via PRs.
- [ ] SIM polish: dispense animation, nicer machine body, bKash/card fake modal, error states (sold out / suspended / offline), mobile layout, sound optional.
- [ ] Support M2: receipt print layout, renewal reminder email template.
- [ ] Tests, tenancy tests, 360 px.

**Done when:** duplicate slot code rejected, capacity < current qty rejected, other company's products can't be used · every audited action yields a row · changing offline-hours N changes detection · export contains only own data and the Sheets link opens.
**Demo moment:** change a product price → finder updates; export to Sheets; show audit trail of the whole demo.

---

## 6. Dependency map (who unblocks whom)

```
Skeleton ─► everyone
M4-1 (products/slots) ─► M1-2 stock forms, M3-2 suggestions, M3-3 sales entry, simulator display
M2-2 status service    ─► M1-2, M3-2, purchase, dashboards      (skeleton default covers day 1)
M2-3 notifications     ─► M1-3 faults, M3-2 notices, M2-1/2/4   (skeleton default covers day 1)
M1-1 machines          ─► M2-1 applications, M3-1 finder        (seeded data covers day 1)
M1-4 replenisher form  ─► M2-1 approval inbox                   (seeded pending company covers day 1)
M3-2 task completion   ─► M4-2 history (via ReplenishmentRecorder, default exists)
M2-1 payment           ─► M2-4 renewal (same code)
```
Because the skeleton ships working defaults and rich seed data, **nobody waits for anybody** in P1.

---

## 7. Integration checkpoints (P3)

Run these cross-feature scenarios together (pair of owners in brackets):

1. **Onboard a company:** register as replenisher (M1-4) → admin approves (M2-1) → company logs in → adds products (M4-1) → adds operator (M1-4) → operator sets password.
2. **Get a machine:** user applies (M2-1) → admin requests info → user resubmits → admin approves → pays (fake then SSLCommerz sandbox) → receipt → machine active on finder (M3-1).
3. **Sell:** simulator buy (skeleton) → pin, stock, ticker, analytics (M2-2, M3-4) → low stock → Needs Restocking.
4. **Restock:** notice (M3-2) → operator phone page → collect → navigate → restock → history (M4-2) → status Normal (M2-2) → audit entries (M4-3).
5. **Fault:** guest QR report (M1-3) → minor goes to company → assign → resolve → close; hardware goes to admin.
6. **Offline & expiry:** time-travel a machine's `last_reported_at` and an allocation's `valid_until` (M2-2, M2-4) → notifications, suspension, purchase refused, renewal reactivates.
7. **Exports:** CSV and Sheets for the company; check no foreign data (M4-4).
8. **Tenancy sweep:** try every URL as another company (all must 404/403).

---

## 8. Risks and mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Skeleton takes longer than planned | everyone idle | Cut scope: S9 (simulator) can be minimal; S10 seeds can be reduced; do S0–S8 first and release at "gate-lite" |
| Merge conflicts in shared files | wasted days | Folder ownership, per-feature route files, pre-filled nav, schema owned by skeleton |
| Schema missing a column | cascade of changes | P0b review window; additive migrations only; `contract` issues |
| API keys/billing (Google Maps needs billing enabled) | blocked M1/M3 | Create keys during P0b; fake drivers for Directions/Sheets/Payment; map key restricted to `localhost` |
| SSLCommerz sandbox quirks | M2 stuck | Fake gateway first; real integration is only the last 25 % of M2-1; validate via IPN + `val_id` API |
| WebSocket flakiness during demo | demo fails | 30 s polling fallback on all live views; start all processes with `composer dev`; rehearse |
| One member overloaded (M2) | late | Priority order in M2 workplan; M4 helps with receipts/emails |
| Time-based features hard to test (offline, expiry) | unverified | Artisan commands accept `--now=`; seeds include machines already 25 h silent and an allocation expiring tomorrow |
| Demo data drift between laptops | "works on mine" | Deterministic seeders; everyone re-seeds before demo |

---

## 9. Demo script (target ≈ 7 minutes, rehearse 3×)

Use two windows side by side (admin/company on the left, simulator on the right) plus a phone-width window for the operator.

1. **Find** (30 s): guest opens the finder → pins, hover card with products & prices, "Get directions".
2. **Apply & pay** (90 s): user applies for an available machine → admin approves → user pays (sandbox) → receipt → machine turns green.
3. **Setup** (45 s): the new replenisher adds a product and an operator; operator ID email arrives.
4. **Buy** (90 s): click a pin → simulator → buy items → on the other window: stock drops, ticker + analytics move, pin turns amber when low. *Two windows buy the last item → only one succeeds.*
5. **Restock** (90 s): Notice → operator phone page buzzes → Navigate → complete → pin green → replenishment history entry.
6. **Fault** (45 s): scan QR (open URL) → minor fault routed to company; hardware fault goes to Vendigo.
7. **Control** (45 s): offline machine notification; expire an authority → machine suspended and refuses purchases; show audit log and a Sheets export.

---

## 10. First actions — what to do today

1. **Decide the conflicts** in REQUIREMENTS §2 (especially C3, C4, C8) and the four open questions at the bottom. Anything you change, tell me and I'll update all three docs.
2. **Confirm member ↔ number mapping** (§2).
3. **Create the GitHub repo** and invite everyone; turn on branch protection for `main`.
4. **Start the skeleton** (SKELETON.md §18, S0 first). Teammates start P0b (§4) the same day.
5. Create issues from §5 (one per checkbox group) once the skeleton is merged.
