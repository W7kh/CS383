# Rentify – Car Rental Agency Management System

CS383 – Enterprise Web Application Development · Yanbu Industrial College
Laravel 13 · PHP 8.3 · MySQL 8 · Blade + Bootstrap 5 (LTR/RTL) · Sanctum REST API · SOAP 1.1

Rentify manages a car rental agency end to end: a public fleet catalogue, online reservations with
double-booking protection, a booking workflow for agents (confirm → pickup → return), manual payments,
maintenance tracking, role-based dashboards with charts, a REST API, a SOAP web service, and a full
English/Arabic interface.

---

## Test accounts

Password for **every** account: `password`

| Role | Email | What to try |
|---|---|---|
| Admin | `admin@rentify.test` | Dashboard charts, Manage Cars (soft delete/restore), Categories, Users & roles, Activity Logs |
| Agent | `agent@rentify.test` | Confirm/reject bookings, pickup/return (with damage report), payments, maintenance |
| Customer | `customer@rentify.test` | Browse & filter cars, book a car, cancel a pending booking, report a bank transfer on a confirmed booking, booking history |
| Agent 2 | `faisal.agent@rentify.test` | – |
| Customers | `abdullah@example.com`, `noura@example.com`, … (10 more) | – |

The seeders create 22 cars, 144 bookings, 119 payments (including 5 customer bank transfers waiting
for verification) and 17 maintenance records with consistent statuses (same data on every run).

---

## Installation (Laragon on Windows)

Requirements: Laragon with PHP 8.3, MySQL 8, Composer, and the PHP extensions `pdo_mysql`, `mbstring`,
`intl`, `fileinfo` and **`soap`** (Laragon → Menu → PHP → Extensions → soap, then restart).
Check with `php -m | findstr soap`. Node.js is **not** needed: Bootstrap and Chart.js load from a CDN.

```bash
cd C:\laragon\www
git clone <repository-url> rental-management-system
cd rental-management-system

composer install
copy .env.example .env
php artisan key:generate

# create the database (or use HeidiSQL from Laragon)
mysql -uroot -e "CREATE DATABASE rentify CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate:fresh --seed
php artisan storage:link
```

Open **http://rental-management-system.test** (Laragon creates the virtual host automatically;
Apache `mod_rewrite` removes `index.php` from URLs). Without Laragon: `php artisan serve` → http://localhost:8000
(then set `APP_URL` accordingly).

Important `.env` values:

```
APP_NAME=Rentify
APP_URL=http://rental-management-system.test
APP_DEBUG=true          # set to false in production
DB_CONNECTION=mysql
DB_DATABASE=rentify
LOG_CHANNEL=daily       # storage/logs/laravel-YYYY-MM-DD.log
```

## Running the tests

```bash
php artisan test
```
80 PHPUnit feature tests, run on an in-memory SQLite database (configured in `phpunit.xml`), so the
MySQL data is never touched. Results: [docs/test-results.md](docs/test-results.md).

## APIs

| | Docs | Try it |
|---|---|---|
| REST (Sanctum) | [docs/api.md](docs/api.md) | Import [docs/postman/Rentify.postman_collection.json](docs/postman/Rentify.postman_collection.json) into Postman, run **Login** first |
| SOAP 1.1 | [docs/soap.md](docs/soap.md) | WSDL: `http://rental-management-system.test/soap?wsdl` (SoapUI) · `php artisan rentify:soap-demo` (PHP SoapClient) |
| Telegram bot [Bonus] | [docs/telegram.md](docs/telegram.md) | Add a bot token to `.env`, run `php artisan rentify:telegram-poll`, press **Connect Telegram** in the dashboard |

---

## Features

- **Public site** (built from the PrimeDrive template): landing page, fleet catalogue with filters
  (dates, category, transmission, fuel, price), car details, booking form.
- **Bookings:** server-side price calculation; dates validated (`after_or_equal:today`, `after:pickup_date`);
  overlapping bookings prevented inside `DB::transaction()` with `lockForUpdate()`;
  status flow `pending → confirmed → active → completed` (or `rejected` / `cancelled`).
- **Agents:** book on behalf of customers, confirm/reject, hand over, receive back with optional damage report
  (creates a maintenance record).
- **Payments:** recorded manually by agents (cash / card / bank transfer; pending / paid / refunded / rejected),
  cannot exceed the balance, never deleted. No payment gateway (as specified).
- **Customer bank transfers** [Additional]: on a confirmed booking the customer reports a transfer (amount, date,
  reference). It is saved as *pending* and only counts as paid after an agent verifies it against the bank account
  (Verify / Reject). The customer can never mark a payment as paid.
- **Maintenance:** car status follows the records (`in_progress` → car in maintenance; completed → available).
- **Admin:** cars CRUD with photo upload and soft delete/restore, categories, users and roles, activity log.
- **Dashboards:** admin (8 KPIs, monthly revenue bar chart, booking-status doughnut, recent bookings),
  agent (pending, confirmed, awaiting pickup/return), customer (own statistics and history).
- **Telegram bot** [Bonus]: browse cars, check availability, book, follow and cancel bookings from Telegram;
  staff confirm/reject with buttons; booking notifications. Reuses `BookingService` and `BookingPolicy`
  ([docs/telegram.md](docs/telegram.md)).
- **English / Arabic** with RTL layout (session-based switcher).
- **Security:** route groups with `auth` + custom `role` middleware, Gates, `BookingPolicy`, CSRF on every form,
  escaped output only (`{{ }}`, no `{!! !!}`), role not mass-assignable, login throttling on the API.

## Documentation

| Document | Content |
|---|---|
| [docs/architecture.md](docs/architecture.md) | Project overview, system architecture, folder structure, Laravel 13 vs. Laravel 11 slides, technology ↔ lecture map |
| [docs/er-diagram.md](docs/er-diagram.md) | ER diagram (Mermaid), tables, foreign-key rules |
| [docs/rbac.md](docs/rbac.md) | RBAC matrix and how each rule is enforced |
| [docs/api.md](docs/api.md) · [docs/soap.md](docs/soap.md) | REST and SOAP specifications with real request/response examples |
| [docs/telegram.md](docs/telegram.md) | Telegram bot: setup, account linking, commands, notifications |
| [docs/image-credits.md](docs/image-credits.md) | Authors and licenses of the car photos (Wikimedia Commons) |
| [docs/test-results.md](docs/test-results.md) | Test plan and results |
| [docs/schedule.md](docs/schedule.md) | 7-week schedule and task allocation |
| [docs/journal.md](docs/journal.md) | Development journal |
| [docs/challenges.md](docs/challenges.md) | Challenges and solutions |
| [docs/ai-disclosure.md](docs/ai-disclosure.md) | AI usage disclosure |

## Credits

- UI based on the free **"Prime Drive" Bootstrap 5 template** (Pinegrow *Design of the Week*), adapted to Blade
  with our own colour overrides (`public/css/rentify.css`) so it works with the Bootstrap 5 CDN in LTR and RTL.
- [Laravel](https://laravel.com), [Bootstrap 5](https://getbootstrap.com), [Chart.js](https://www.chartjs.org),
  Google Fonts *Maven Pro* and *Cairo*. "About" photo from Unsplash (used by the template).
- Car photos from **Wikimedia Commons** (CC BY / CC BY-SA, background removed); authors and licenses in
  [docs/image-credits.md](docs/image-credits.md).
- Date picker: [flatpickr](https://flatpickr.js.org) (MIT).
