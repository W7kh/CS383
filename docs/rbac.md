# Role-Based Access Control (RBAC)

Roles are stored in `users.role` (`admin`, `agent`, `customer`) and checked the way Lecture 06 shows:
`auth()->user()->role === 'admin'`. New registrations are always `customer` (the `role` column is not mass-assignable).

## Matrix

| Feature | Admin | Agent | Customer | Guest |
|---|:-:|:-:|:-:|:-:|
| Browse / search / filter cars, car details | ✔ | ✔ | ✔ | ✔ |
| Own dashboard | ✔ admin | ✔ agent | ✔ customer | – |
| Create booking | ✔ for a customer | ✔ for a customer | ✔ for self | – |
| View booking | all | all | **own only** | – |
| Cancel booking | pending / confirmed | pending / confirmed | **own + pending only** | – |
| Confirm / reject / pickup / return | ✔ | ✔ | ✘ | – |
| Record / edit payments | ✔ | ✔ | view own (on booking page) | – |
| Report a bank transfer (saved as *pending*) | ✘ | ✘ | **own booking**, confirmed/active/completed, balance left | – |
| Verify / reject a reported transfer | ✔ | ✔ | ✘ | – |
| Maintenance records | ✔ | ✔ | ✘ | – |
| Manage cars (CRUD, soft delete, restore) | ✔ | ✘ | ✘ | – |
| Manage categories | ✔ | ✘ | ✘ | – |
| Manage users & assign roles | ✔ | ✘ | ✘ | – |
| Revenue charts, activity logs | ✔ | ✘ | ✘ | – |
| REST API: cars, availability | ✔ | ✔ | ✔ | ✔ |
| REST API: bookings | ✔ (any) | ✔ (any) | own only | 401 |
| SOAP: cars, availability | ✔ | ✔ | ✔ | ✔ |
| SOAP: booking status | needs booking id **and** customer e-mail | | | |

✘ = HTTP **403** (or hidden in the menu). Guests trying a protected page are redirected to the login page
(API: **401**).

## How it is enforced (defence in depth)

| Layer | Mechanism | Example |
|---|---|---|
| Routes | Route groups with `auth` + custom `role` middleware | `Route::middleware(['auth', 'role:admin'])->prefix('admin')` |
| | | `Route::middleware(['auth', 'role:admin,agent'])` for payments, maintenance, booking actions |
| Middleware | `App\Http\Middleware\RoleMiddleware` → `abort(403)` if the role is not in the list | alias `role` registered in `bootstrap/app.php` |
| Gates | `AppServiceProvider::boot()` | `manage-bookings` (admin, agent), `manage-fleet`, `view-reports` (admin) |
| Policies | `App\Policies\BookingPolicy` | `view`, `cancel`, `manage`, `pay` → `Gate::authorize('view', $booking)` in web and API controllers |
| Queries | Customers always read through their relationship | `auth()->user()->bookings()` → another customer's id in the URL cannot leak data |
| Views | `@auth` / `@guest`, `@can`, role checks in the side menu | only allowed buttons are shown (the routes still check again) |
| API | `auth:sanctum` + the same policy | `GET /api/v1/bookings/{id}` → 403 for another customer's booking |
| Forms | `@csrf` on every POST/PUT/PATCH/DELETE; `role` not mass-assignable | |

All of these rules are covered by feature tests (see [test-results.md](test-results.md)), e.g.
*Wrong role gets 403*, *Customer cannot see or cancel another customers booking*,
*Registration always creates a customer*.
