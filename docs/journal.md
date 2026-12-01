# Development Journal

One entry per phase: what was built, decisions taken, problems met. The technical content below records what
was actually done; **add your own dates, who worked on what, and personal reflections** in the marked spaces.

---

## Phase 1 – Analysis and planning
**Date / students:** _…_

- Inspected the environment: Laravel 13.17 skeleton, PHP 8.3.30 (Laragon, not on PATH), MySQL 8.4.3,
  Node 24 (not needed). `ext-soap` was **disabled** → enabled in Laragon before Phase 5.
- Chose to keep the project folder `c:\laragon\www\rental-management-system` instead of the path in the brief.
- Evaluated the downloaded template **PrimeDrive_BS5**: Bootstrap 5.1, no jQuery, but only a single landing page
  and a compiled theme without an RTL build. Decision: keep Bootstrap on the CDN (LTR/RTL switch) and copy only the
  template colours and font into a small `rentify.css`; build dashboards with plain Bootstrap components.
- Produced the schema, ER diagram, RBAC matrix, lecture map and risk list.

**Reflection:** _…_

## Phase 2 – Foundation
**Date / students:** _…_

- `.env` → MySQL `rentify`, `LOG_CHANNEL=daily`. Laravel UI Bootstrap auth installed (v4.6 works with Laravel 13).
- Migrations for all tables with foreign keys (`restrict` for bookings/payments, `cascade` for maintenance) and soft deletes.
- `RoleMiddleware` registered as `role` in `bootstrap/app.php`; Gates in `AppServiceProvider`; `BookingPolicy`.
- Template split into `layouts/app`, `partials/navbar`, `partials/footer`, `partials/car-card`; `@vite` removed.
- `SetLocale` middleware + `/lang/{locale}` switcher; `dir="rtl"` and `bootstrap.rtl.min.css` for Arabic.
- Made `role` non-fillable so registration cannot create an admin.

**Reflection:** _…_

## Phase 3 – Dashboards and CRUD
**Date / students:** _…_

- Admin resource controllers for cars (photo upload to `storage/app/public/cars`, soft delete + restore),
  categories, users/roles; activity log page.
- Dashboards with statistic cards and Chart.js (monthly revenue bar chart, booking-status doughnut).
- Public catalogue with filters, including an availability filter by dates (`Car::availableBetween()`).
- Darkened the template's orange for text links/buttons to meet contrast requirements.

**Reflection:** _…_

## Phase 4 – Bookings, payments, maintenance
**Date / students:** _…_

- `BookingService::create()`: `DB::transaction()` + `lockForUpdate()` on the car row + overlap check + server-side price.
- Booking workflow and status guard; damage report on return creates a maintenance record.
- Payments (balance check, no deletion), maintenance with `Car::refreshStatus()`.
- Verified the `FOR UPDATE` lock on MySQL manually (SQLite in tests has no row locks).

**Reflection:** _…_

## Phase 5 – REST API and SOAP
**Date / students:** _…_

- `php artisan install:api` (routes/api.php + Sanctum). Endpoints under `/api/v1`, API Resources, login throttling.
- Static WSDL (document/literal), `SoapServer` endpoint excluded from CSRF, 4 operations, SOAP Faults.
- `rentify:soap-demo` artisan command with `SoapClient`; Postman collection; API and SOAP documentation.

**Reflection:** _…_

## Phase 6 – Localization, seeders, polish
**Date / students:** _…_

- Arabic `validation.php` (with Arabic field names), `auth.php`, `passwords.php`, `pagination.php`, `ar.json`.
- Password/verify pages restyled and translated; localization tests that keep EN/AR keys in sync.
- Seeders: 14 users, 22 cars, 144 bookings, 116 payments, 17 maintenance records, deterministic (`mt_srand`).

**Reflection:** _…_

## Addition – Customer bank-transfer reporting
**Date / students:** _…_

- Question raised: "why can't the customer pay?" The brief specifies manual payments by staff and no gateway.
- Added a safe customer step: on a confirmed booking the customer reports a bank transfer (amount, date, reference);
  it is stored as `pending` and counts as paid only after an agent clicks **Verify** (or **Reject**).
- New migration (`reference` column, `rejected` status), `BookingPolicy::pay`, `BankTransferController`,
  Verify/Reject actions, agent dashboard counter, 8 new tests.

**Reflection:** _…_

## Phase 7 – Testing and documentation
**Date / students:** _…_

- Feature tests passing (80 after the bank-transfer addition); README with installation and test accounts;
  documentation set in `docs/`.

**Reflection:** _…_
