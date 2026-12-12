# 15-minute team walkthrough

Do this once, together or alone, before you write any feature code. By the end you will have the app running, have seen every role, bought something from a machine and watched the whole system react, and know where your own code goes.

## 1. Run it (5 min)

Follow the setup in [README.md](../README.md) and [project_setup.md](project_setup.md), then:

```powershell
php artisan migrate:fresh --seed
composer dev
```

`composer dev` starts the app (http://localhost:8000), the queue worker, the real-time server, Vite, the machine simulator (http://localhost:8001) and the scheduler. If a page says "not loading", one of those is not running.

## 2. See every role (4 min)

All passwords are `password` (dev only). Log in on the tab that matches the role.

| Role | Login | What to look at |
|---|---|---|
| Admin | `admin@vendigo.test` | Dashboard, Machines, Approvals, Payments, Faults, Sales, Analytics |
| Company (PRAN) | `pran@vendigo.test` on the **Replenisher** tab | My machines, Restock, Operators, Sales, Renewals |
| Company (Akij) | `akij@vendigo.test` | Same screens, different data: companies never see each other's rows |
| Operator | `rahim4821` on the **Operator** tab | Open this one on a phone-sized window: Today, My tasks, Faults |
| User | `nadia@vendigo.test` on the **User** tab | The map, machine details, applications |

Click a pin on the map: it opens the machine page with a route. Hover shows only the name and address.

## 3. Watch it be live (3 min)

1. Log in as `pran@vendigo.test` and open **My machines** or **Sales** (look for the green **Live** badge in the top bar).
2. In another window open http://localhost:8001/?machine=VND-0001 (PRAN's machine) and buy an item. Choose bKash, wait for the receipt.
3. Go back: the stock and sales changed without a reload. The admin pages move too.

That purchase is `POST /api/v1/machines/{code}/purchase`: one database transaction with row locks, so two people buying the last item can never both win (`tests/Concurrency`). It then fires `SaleRecorded` and `StockChanged`, which every open page listens for (`resources/js/live.js`).

## 4. Find your code (2 min)

Every feature has the same shape:

| Part | Where |
|---|---|
| Controller | `app/Modules/<Feature>/Http/Controllers/` |
| Routes | `routes/modules/<feature>.php` (loaded automatically) |
| Views | `resources/views/modules/<feature>/` |
| Tests | `tests/Feature/<Feature>/` |

Open your feature's controller: the comment on top names the feature ID and owner and says what is built and what is still to do. Many pages already show real demo data read-only; you add the forms and actions. A page that still says "Not built yet" is a stub to replace.

Use the shared services instead of writing tables directly: `StockService` (the only thing that changes stock), `MachineStatusService`, `NotificationService`, `AuditLogger`, `SettingsService`. They are described in [SKELETON.md](SKELETON.md) section 11.

## 5. Your first task (1 min)

1. Open your feature's issue (one per feature, see [issues/](issues/)).
2. `git checkout -b feat/m<your number>-<short-name>`
3. Make the change, add Pest tests (copy a nearby test), run `./vendor/bin/pint` and `php artisan test`.
4. Open a pull request. One teammate reviews, then squash merge.

Rules in one line each: edit only your own folders, never commit `.env` or keys, change a shared service or table only through a `contract` issue, keep migrations additive.

## If something breaks

See the Troubleshooting section of [project_setup.md](project_setup.md). When in doubt: `php artisan migrate:fresh --seed` puts the demo world back.
