# M4-1 to M4-4 implementation notes

## Product catalog and slots
- Replenishers create and edit products under their own tenant, including optional image upload (`public` disk), SKU, price, active state and category.
- Deactivation is blocked with a warning if any assigned slot contains stock until the user explicitly confirms.
- Slot code uniqueness is per machine. Slot capacity cannot be saved below its current quantity; updates lock the slot row while checking.
- Product assignment is tenant-scoped and only active products can be newly assigned. An already assigned inactive product can be retained while editing other slot fields.
- Finder pages read the product's current `unit_price`, so price edits are reflected on the next page load without a separate cache update.

## Replenishment history
- `ReplenishmentRecorder` remains the single writer. The task ID is unique in the history table and the recorder rejects duplicate completion attempts.
- Company and operator history pages support date and machine filters; company history also filters by operator and has a filtered CSV download.

## Activity audit
- Admin sees all events; a company sees only rows for its own `replenisher_id`. The viewer is paginated, filterable and read-only, with expandable before/after metadata.
- Login success/failure/logout, product and slot changes, imports, payment status events, application decisions, fault status changes, company review/reinstatement, operator changes, settings, stock/restock and exports are written through `AuditLogger`.

## Settings and exports
- Platform defaults include fees, authority period in days, low-stock threshold and offline hours. Company settings can override low-stock/offline defaults and update business contact details.
- CSV exports are stored privately and downloaded through an authenticated, tenant-scoped route. Admin exports are platform-wide; company exports are restricted to that company's machines, stock, sales and faults.
- For real Google Sheets, set `SHEETS_DRIVER=google`, place the Google service-account JSON at the configured `GOOGLE_SERVICE_ACCOUNT_JSON` path (default `storage/app/google-service-account.json`), enable Google Sheets API and Google Drive API, and allow the service account to share the generated sheet with the requesting user's email. The app shares the created sheet as reader with that email and returns the Google Sheets URL.
- Run `php artisan storage:link` once to serve uploaded product images from the public disk.
