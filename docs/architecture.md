# Project Overview & System Architecture

## 1. Project overview

**Rentify** is a web system for a car rental agency. It replaces paper/Excel booking with:

- a public website where customers browse the fleet, check availability and request bookings;
- a back office where agents run the rental workflow (confirm, hand over, receive back, record payments,
  report damage) and admins manage the fleet, users, and see revenue statistics;
- two machine interfaces for other systems: a **REST API** (JSON, Sanctum tokens) and a **SOAP web service** (XML, WSDL).

| Role | Main tasks |
|---|---|
| Admin | Fleet & category management, users and roles, all bookings/payments/maintenance, revenue dashboard, activity logs |
| Agent | Bookings for customers, confirm/reject, pickup/return, damage reports, payments, maintenance |
| Customer | Register, browse/search cars, book, cancel own pending bookings, see own history and payment status |

## 2. Architecture

Rentify is a classic **MVC** Laravel application (Lecture 03/04). Business rules live in controllers and models;
the only service class is `BookingService`, because the same availability/transaction logic is used by the website,
the REST API and the SOAP service (Lecture 09: no extra layers unless they remove duplication).

```mermaid
flowchart LR
    subgraph Clients
        B[Browser<br/>Blade + Bootstrap 5]
        P[Postman / mobile app<br/>JSON]
        S[SoapUI / SoapClient<br/>XML]
    end

    subgraph Laravel 13
        R1[routes/web.php] --> MW1[web middleware<br/>session · CSRF · SetLocale<br/>auth · role:admin,agent]
        R2[routes/api.php] --> MW2[api middleware<br/>auth:sanctum · throttle]
        MW1 --> C1[Controllers<br/>Car, Booking, Payment,<br/>Maintenance, Admin/*]
        MW1 --> SC[SoapController<br/>SoapServer + WSDL]
        MW2 --> C2[Api/V1 Controllers<br/>+ API Resources]
        C1 --> POL[Gates & BookingPolicy]
        C2 --> POL
        C1 --> BS[BookingService<br/>DB::transaction + lockForUpdate]
        C2 --> BS
        SC --> SS[RentifySoapService] --> BS
        C1 --> M[Eloquent Models<br/>User, Car, Booking, ...]
        BS --> M
        C1 --> V[Blade views<br/>lang/en · lang/ar]
    end

    B --> R1
    P --> R2
    S --> R1
    M --> DB[(MySQL 8<br/>rentify)]
    C1 -. Log facade .-> L[(storage/logs<br/>daily)]
```

### Request lifecycle (example: a customer books a car)

1. `POST /bookings` → web middleware: session, **CSRF check**, `SetLocale`, `auth`.
2. `BookingController@store` validates the input (`$request->validate`, Lecture 06).
3. `BookingService::create()` opens a transaction, locks the car row (`SELECT … FOR UPDATE`), checks for an
   overlapping booking, calculates days and price, inserts the booking.
4. `ActivityLog::record()` writes to the `activity_logs` table and to the daily log file.
5. Redirect to `bookings.show`, where `Gate::authorize('view', $booking)` (BookingPolicy) protects the record.

## 3. Folder structure (main files)

```
app/
  Http/
    Controllers/
      Admin/              DashboardController, CarController (resource), CategoryController, UserController, ActivityLogController
      Agent/ Customer/    DashboardController
      Api/V1/             AuthController, CarController, BookingController        (REST)
      BookingController.php  PaymentController.php  MaintenanceController.php  BankTransferController.php
      CarCatalogController.php  HomeController.php  LanguageController.php  SoapController.php
    Middleware/           RoleMiddleware.php (alias "role"), SetLocale.php
    Resources/            CarResource.php, BookingResource.php                      (API Resources, Lecture 08)
  Models/                 User, Category, Car, Booking, Payment, Maintenance, ActivityLog
  Policies/               BookingPolicy.php
  Services/               BookingService.php      (availability + double-booking prevention)
  Soap/                   RentifySoapService.php  (SOAP operations)
  Providers/AppServiceProvider.php                 (Gates, Bootstrap 5 pagination)
bootstrap/app.php         middleware aliases, CSRF exception for /soap, JSON errors for /api
database/
  migrations/  factories/  seeders/                (Users, Categories, Cars, Bookings, Payments, Maintenance)
lang/en/  lang/ar/  lang/ar.json                   (messages.php, validation.php, auth.php, ...)
public/
  css/rentify.css         template colours on top of the Bootstrap CDN
  wsdl/rentify.wsdl       static WSDL
resources/views/
  layouts/ (app, dashboard)  partials/  home  cars/  bookings/  payments/  maintenances/
  admin/ (cars, categories, users, activity-logs)  dashboard/  auth/  errors/
routes/  web.php  api.php  console.php (rentify:soap-demo)
tests/Feature/            73 PHPUnit tests
docs/                     this documentation + Postman collection
```

## 4. Laravel 13 vs. the Laravel 11 course slides

The course slides use Laravel 11. Our environment runs Laravel 13 on PHP 8.3. Where they differ we used the
Laravel 13 way:

| Topic | Slides (Laravel 11) | Rentify (Laravel 13) |
|---|---|---|
| Middleware aliases | `app/Http/Kernel.php` → `$middlewareAliases` | `bootstrap/app.php` → `->withMiddleware(fn ($m) => $m->alias([...]))` |
| Global web middleware | `Kernel.php` `$middlewareGroups['web']` | `$middleware->web(append: [SetLocale::class])` |
| CSRF exceptions | `VerifyCsrfToken::$except` | `$middleware->validateCsrfTokens(except: ['soap'])` |
| Controller middleware | `$this->middleware('auth')` in the constructor | Middleware on **route groups**. (laravel/ui restores the old base controller, so its generated auth controllers still use `$this->middleware()`.) |
| API routes | `routes/api.php` exists by default | Created with `php artisan install:api` (also installs Sanctum) |
| Language files | `lang/` exists by default | Created with `php artisan lang:publish` |
| Policies | registered in `AuthServiceProvider::$policies` | auto-discovered by name (`Booking` → `BookingPolicy`); `Gate::authorize()` in controllers |
| API auth | Passport demonstrated | Sanctum (named in Lecture 08; lighter, default in Laravel 13) |

## 5. Technology ↔ CS383 lecture map

Labels: **[Course]** taught in the slides · **[Course-mentioned]** named but not taught · **[Additional]** beyond the slides.

| Technology / feature | Label | Where |
|---|---|---|
| Routing, controllers, resource controllers | Course (L03–04) | `routes/web.php`, `Admin/CarController` |
| Blade `@extends/@yield/@section/@include`, `@auth/@guest` | Course | `resources/views/layouts`, `partials` |
| Migrations, Eloquent, relationships, soft deletes | Course (L05) | `database/migrations`, `app/Models` |
| Seeders, factories, pagination (`paginate(10)`, `links()`) | Course (L05) | `database/seeders`, list pages |
| Validation, `@csrf`, `@method`, `old()`, `$errors` | Course (L06) | all forms |
| Custom role middleware | Course (L06) | `RoleMiddleware` |
| Gates & Policies | Course (L06) | `AppServiceProvider`, `BookingPolicy` |
| Localization (`lang/`, `__()`, `App::setLocale`) | Course (L06) | `lang/en`, `lang/ar`, `SetLocale` |
| Laravel UI Bootstrap auth | Course-mentioned | `auth/*` views, `Auth::routes()` |
| SOAP theory (Envelope/Header/Body/Fault, WSDL) | Course (L07) | `docs/soap.md` |
| SOAP implementation (`SoapServer`, `SoapClient`) | Additional | `SoapController`, `RentifySoapService`, `rentify:soap-demo` |
| REST API, API Resources, status codes | Course (L08) | `routes/api.php`, `Api/V1`, `Http/Resources` |
| Laravel Sanctum | Course-mentioned (L08) | `AuthController` |
| Postman / cURL | Course (L08) | `docs/postman`, `docs/api.md` |
| Log facade, daily channel, `APP_DEBUG` | Course | `ActivityLog::record()`, `.env` |
| PHPUnit feature tests | Course | `tests/Feature` |
| Simplicity, no over-engineering | Course (L09) | single `BookingService`, no repositories |
| Bootstrap template, RTL stylesheet switch | Additional | `layouts/app.blade.php`, `public/css/rentify.css` |
| Chart.js dashboards | Additional | `dashboard/admin.blade.php` |
| `DB::transaction` + `lockForUpdate` double-booking prevention | Additional | `BookingService` |
| Activity log table | Additional | `ActivityLog` model, admin page |

## 6. Key design decisions

- **One overlap rule** – `Booking::scopeOverlapping()` (existing.pickup < new.return AND existing.return > new.pickup,
  ignoring cancelled/rejected) is used by the catalogue search, `BookingService`, the REST API and SOAP.
- **Price on the server** – `days` and `total_price` are never accepted from a form or API request.
- **Car status is derived** – `Car::refreshStatus()` recalculates `available / rented / maintenance` from bookings and
  maintenance records after every pickup, return and maintenance change.
- **History is never lost** – users, cars and bookings use soft deletes; bookings and payments use `restrictOnDelete()`;
  payments cannot be deleted (only refunded).
- **`role` is not mass-assignable** – a visitor cannot register as admin by adding `role=admin` to the form.
- **No payment gateway; customers report transfers** – the brief specifies manual payments. Customers may report a
  bank transfer, but it is always stored as `pending` (method and status are set by the server, not the form) and only
  becomes revenue when staff verify it. A "Pay now" button that marks a booking as paid would let anyone skip paying,
  and real card payments would require a gateway and PCI-DSS compliance.
