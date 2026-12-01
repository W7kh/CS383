# Test Plan & Results

## Setup
- **Framework:** PHPUnit 12 (the project's default `phpunit.xml`; Pest is not used).
- **Database:** in-memory SQLite (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` in `phpunit.xml`), rebuilt for every
  test with the `RefreshDatabase` trait, so the MySQL data is never touched.
- **Run:** `php artisan test` (or `php vendor/bin/phpunit --testdox` for the list below).
- **Test data:** model factories (`database/factories`).

## Result

**80 tests, 336 assertions – all passing** (PHP 8.3.30, Laravel 13, ~3 s).

Run on 2026-12-01 with `php vendor/bin/phpunit --testdox`:

| Suite | Tests | What it proves |
|---|---:|---|
| AuthAndRbac | 9 | Template layout LTR/RTL, language switch, registration always creates a customer, each role reaches its own dashboard, guests → login, wrong role → 403, Gates, BookingPolicy |
| CarManagement | 8 | Admin car CRUD with photo upload, validation errors (unique plate, price, enum), soft delete + restore, rented car cannot be deleted, agents/customers get 403, category in use cannot be deleted |
| CarCatalog | 6 | Public browse shows available cars only, filters, date search hides overlapping bookings, back-to-back is not an overlap, invalid dates rejected, details page |
| Booking | 13 | Server-side price, **date validation**, **double booking prevented** (start/end/inside overlaps), back-to-back and after-cancellation allowed, maintenance car not bookable, agent books for customer, customers cannot see/cancel others' bookings (403), cancel own pending only, full confirm → pickup → return workflow with car status, damage report creates maintenance, invalid status transitions refused |
| BankTransfer | 8 | Customer transfer is stored as pending (form cannot force "paid"), amount limited to what is still open, reference/date validated, only own confirmed booking (403 otherwise), agent verifies → paid / rejects → rejected, customer cannot verify |
| PaymentAndMaintenance | 9 | Agent records payment, amount ≤ balance, pending booking not payable, paid needs a date, refund removes revenue, maintenance sets/clears car status, multiple open records, rented car cannot enter maintenance |
| DashboardAndUserManagement | 6 | Admin statistics and chart data, customer sees only own bookings, agent counters, admin creates user/changes role, admin cannot delete/demote self, non-admins get 403 |
| Api | 9 | **Sanctum** login token, 401 wrong password, 422 validation, logout revokes token, 401 without token, car list/details/404, availability, create booking 201 + double booking 422, 403 on another customer's booking |
| Soap | 7 | WSDL served, **SOAP XML responses** for all 4 operations, SOAP Faults (unknown car, bad dates, wrong e-mail, malformed XML, unknown operation) with HTTP 500 |
| Localization | 5 | EN/AR message files have identical keys, every key used in a view exists in both languages, Arabic validation and login messages, translated password page |

### Full list
```
Api
 ✔ Login returns a sanctum token
 ✔ Login with wrong password returns 401
 ✔ Logout revokes the token
 ✔ Protected endpoints require a token
 ✔ Cars list and details
 ✔ Availability endpoint
 ✔ Customer creates a booking via api
 ✔ Customer cannot view someone elses booking
 ✔ Owner and agent can view a booking
Bank Transfer
 ✔ Customer submits a transfer which stays pending
 ✔ Customer cannot report more than is still open
 ✔ Reference and date are validated
 ✔ Only the owner can pay and only a confirmed booking
 ✔ Agent verifies a transfer
 ✔ Agent rejects a transfer
 ✔ Customer cannot verify their own transfer
 ✔ Pages show the form and the verify buttons
Auth And Rbac
 ✔ Landing page uses template layout in english
 ✔ Language switch turns page rtl in arabic
 ✔ Unknown locale returns 404
 ✔ Registration always creates a customer
 ✔ Login redirects each role to its dashboard
 ✔ Guest is redirected to login
 ✔ Wrong role gets 403
 ✔ Gates
 ✔ Booking policy protects other customers records
Booking
 ✔ Customer books a car and price is calculated on the server
 ✔ Date validation
 ✔ Double booking is prevented
 ✔ Back to back and after cancellation bookings are allowed
 ✔ Car in maintenance cannot be booked
 ✔ Agent books on behalf of a customer
 ✔ Customer cannot see or cancel another customers booking
 ✔ Customer can cancel own pending booking only
 ✔ Customer cannot use staff actions
 ✔ Full workflow confirm pickup return
 ✔ Return with damage creates maintenance record
 ✔ Invalid status transitions are refused
 ✔ Booking pages render
Car Catalog
 ✔ Guests can browse available cars only
 ✔ Filters by transmission and price
 ✔ Date search hides cars with overlapping bookings
 ✔ Back to back booking is not an overlap
 ✔ Invalid dates are rejected
 ✔ Car details page
Car Management
 ✔ Admin can list cars
 ✔ Admin can create a car with a photo
 ✔ Car validation errors
 ✔ Admin can update a car
 ✔ Delete is soft and car can be restored
 ✔ Rented car cannot be deleted
 ✔ Agents and customers cannot manage cars
 ✔ Category with cars cannot be deleted
Dashboard And User Management
 ✔ Admin dashboard shows statistics and chart data
 ✔ Customer dashboard shows only own bookings
 ✔ Agent dashboard counts
 ✔ Admin can create user with role and change role
 ✔ Admin cannot delete or demote self
 ✔ Non admin cannot manage users
Localization
 ✔ English and arabic message files have the same keys
 ✔ Every messages key used in views exists in both languages
 ✔ Arabic validation messages use arabic field names
 ✔ Arabic login failure message
 ✔ Password reset page is translated
Payment And Maintenance
 ✔ Agent records a payment
 ✔ Payment cannot exceed balance or be for pending booking
 ✔ Paid payment requires a date
 ✔ Refund removes payment from revenue
 ✔ Payments pages render
 ✔ Maintenance sets and clears car status
 ✔ Car stays in maintenance while another record is open
 ✔ Rented car cannot enter maintenance
 ✔ Maintenance pages render
Soap
 ✔ Wsdl is served
 ✔ Get available cars
 ✔ Get car details and fault for unknown car
 ✔ Check car availability
 ✔ Get booking status requires matching email
 ✔ Malformed xml returns a fault
 ✔ Unknown operation returns a fault

OK (80 tests, 336 assertions)
```

## Manual verification (beyond PHPUnit)

| Check | How | Result |
|---|---|---|
| Row lock on MySQL | Called `BookingService` against MySQL with the query log on (inside a transaction that was rolled back) | Query is `select * from cars where id = ? … for update`; overlap rejected; back-to-back accepted |
| REST API on Apache | cURL against `http://rental-management-system.test/api/v1` | 200 login, 401 wrong password, 201 booking, 422 same dates, 401 without token and after logout |
| SOAP over HTTP | `php artisan rentify:soap-demo` (PHP `SoapClient`) and cURL | Correct responses; Client Fault + HTTP 500 for a wrong e-mail |
| UI in a browser | Headless Chromium: English/Arabic, desktop and 390 px phone width, admin/agent/customer | No console errors; RTL mirrors correctly; charts render |
| Seed data consistency | SQL self-join on `bookings` | 0 overlapping bookings among 144 |
| Bank-transfer flow in a browser | Agent confirms → customer reports transfer → agent dashboard counter → agent verifies | Pending → paid, balance 0, no console errors |

## What is not covered by automated tests
- **True concurrency** (two simultaneous requests): SQLite has no row locks, so the lock is verified manually on
  MySQL (above); the overlap logic itself is tested.
- **Visual layout**: checked manually with screenshots, not with automated visual tests.
- **E-mail sending** (password reset mail goes to the log driver in development).
