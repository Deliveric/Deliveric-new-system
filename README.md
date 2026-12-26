# Deliveric — new system

Laravel 12 · PostgreSQL (SQLite for local dev) · Blade, no JS build step.

## Run locally
```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # prints the admin login (or set ADMIN_EMAIL / ADMIN_PASSWORD first)
php artisan serve
php artisan test
```
Production: set `DB_CONNECTION=pgsql` and the DB_* values, then `php artisan migrate --force`.

## Phase 1 — foundation (done)
Login · users · roles with per-module view/manage permissions · warehouses · areas ·
couriers · shippers · price lists (shipper fees per area) · commission lists (courier pay per area).

Design notes
- One generic CRUD screen set driven by `config/deliveric.php`. To add a module, add an entry there
  (the permission keys `<module>.view` / `<module>.manage` appear in the Roles form automatically).
- Price lists and commission lists share the `rate_lists` / `rate_list_items` tables (`type` = price|commission).
  An area with no row falls back to the list default (`RateList::rateFor($areaId)` → `[delivered, returned]`).
- Seeds: 4 roles, the 8 warehouses, the 27 governorates as starter areas, a "Standard" price list and
  commission list (amounts 0 — set the real ones). Replace/extend areas with the real area list.

## Roadmap
2 Shipments & status lifecycle · 3 Ledger / payment & collection reports · 4 Operations (courier sheets, returns, CS) ·
5 Shipper portal & API · 6 Management reports.
