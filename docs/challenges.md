# Challenges & Solutions

Real problems met while building Rentify, and how they were solved.

### 1. The template had no RTL version and no admin pages
**Problem:** PrimeDrive_BS5 ships a 218 KB compiled Bootstrap 5.1 with its colours baked in, and no RTL build.
Using it would break the Arabic layout. It also contains only a landing page.
**Solution:** Load Bootstrap 5.3 from the CDN (`bootstrap.min.css` or `bootstrap.rtl.min.css` by locale) and put only the
template's colours, font and two helper classes into `public/css/rentify.css` (CSS variables). Dashboards and forms
use standard Bootstrap components in the same colours.

### 2. Laravel 13 differs from the Laravel 11 slides
**Problem:** No `app/Http/Kernel.php`, no `routes/api.php`, no `lang/` folder, no `$this->middleware()` in the base controller.
**Solution:** Middleware aliases, the web group and CSRF exceptions are configured in `bootstrap/app.php`;
`php artisan install:api` and `php artisan lang:publish` create the missing files; our controllers get middleware from
route groups. (laravel/ui restores the old base controller, so its generated auth controllers still work.)
See the table in [architecture.md](architecture.md#4-laravel-13-vs-the-laravel-11-course-slides).

### 3. Preventing double bookings under concurrency
**Problem:** Two customers booking the same car at the same moment could both pass the "is it free?" check.
**Solution:** `BookingService` runs check + insert inside `DB::transaction()` and first locks the car row with
`lockForUpdate()` (`SELECT … FOR UPDATE`), so the second request waits and then sees the first booking.
The overlap rule (`existing.pickup < new.return AND existing.return > new.pickup`) lives in one scope,
`Booking::scopeOverlapping()`, used everywhere.

### 4. Dates compared differently in SQLite (tests) and MySQL
**Problem:** A booking returned on the 10th and a new one picked up on the 10th were reported as overlapping in the
tests only. Eloquent's `date` cast stored `2026-12-10 00:00:00` in SQLite's text column, which compares as
greater than `'2026-12-10'`.
**Solution:** Mutators in `Booking` always store `pickup_date` / `return_date` as plain `Y-m-d`, so both databases
compare the same way. A regression test covers back-to-back bookings.

### 5. Blade compiled directives inside a JavaScript comment
**Problem:** The admin dashboard crashed with a PHP syntax error. A JS comment mentioned `@json` and `{!! !!}`,
and Blade compiled them as real directives.
**Solution:** Moved the comment into a Blade comment `{{-- --}}`, which Blade never compiles.

### 6. PHP `SoapServer` terminates the process on its own faults
**Problem:** For malformed XML or an unknown operation, `SoapServer` prints a Fault and then ends the whole PHP process
(this crashed the PHPUnit run, and in production it bypasses Laravel's response handling).
**Solution:** `SoapController` first parses the envelope with `DOMDocument` (with `LIBXML_NONET`, which also blocks XXE)
and returns its own SOAP 1.1 Fault for invalid envelopes and unknown operations. Unexpected errors are logged and
returned as a generic `Server` Fault.

### 7. Car status getting out of sync
**Problem:** A car's status (`available / rented / maintenance`) depends on bookings *and* maintenance records; updating
it by hand in several places would eventually disagree (e.g. a car with two open repairs).
**Solution:** One method, `Car::refreshStatus()`, recalculates the status from the records and is called after pickup,
return and every maintenance change.

### 8. Colour contrast of the template's orange
**Problem:** `#ff8600` text on white has a contrast ratio of about 2.6:1 (WCAG AA requires 4.5:1).
**Solution:** Darker orange (`#b35900`) for links, outline buttons and pagination text; the original orange stays for
filled buttons and backgrounds.

### 9. Arabic validation messages showed English words
**Problem:** With only the English language files, Arabic users saw English validation errors. After a first
translation, field names still appeared as `pickup date` and the rule `after_or_equal:today` showed the English word
"today" inside the Arabic sentence.
**Solution:** `lang/ar/validation.php` with an `attributes` list (Arabic field names) and a `values` list
(`today` → `اليوم`). A test checks the exact Arabic message.

### 10. `ext-soap` disabled and PHP not on PATH
**Problem:** The SOAP extension was off and `php` / `composer` were not available in a normal terminal.
**Solution:** Enabled `soap` in Laragon (Menu → PHP → Extensions) and used the Laragon Terminal.
