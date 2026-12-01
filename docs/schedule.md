# 7-Week Schedule & Task Allocation

Team: **Student A** (back end / data focus) and **Student B** (front end / integration focus).
*Replace "Student A / B" with your names and adjust the split to what each of you actually did.*

Both students review each other's code and must be able to explain every part (pair review at the end of each week).

| Week | Phase | Student A | Student B | Deliverable / check |
|---|---|---|---|---|
| 1 | 1 – Analysis & design | Environment check (PHP, MySQL, ext-soap), database schema, ER diagram | Requirements, RBAC matrix, template evaluation (PrimeDrive BS5), lecture mapping | Approved plan, ER diagram, RBAC matrix |
| 2 | 2 – Foundation | `.env` (MySQL, daily logs), migrations with foreign keys & soft deletes, models & relationships | Laravel UI auth, master layout from the template (LTR/RTL), `rentify.css` | `migrate:fresh` works, login/register styled |
| 2 | 2 – Security | RoleMiddleware + alias in `bootstrap/app.php`, Gates, BookingPolicy | SetLocale middleware, language switcher, 403/404 pages | Wrong role → 403 |
| 3 | 3 – Dashboards & CRUD | Admin CarController (resource, upload, soft delete/restore), Category & User CRUD, activity log | Admin/agent/customer dashboards, Chart.js charts, public catalogue with filters | Admin can manage the fleet |
| 4 | 4 – Business logic | BookingService (transaction + `lockForUpdate` + overlap rule), booking workflow (confirm/reject/pickup/return) | Booking pages, booking form on car page, payment module views | Double booking impossible |
| 4 | 4 – Payments & maintenance | Payment rules (balance, refunds), maintenance ↔ car status (`refreshStatus`) | Maintenance views, damage report on return | Car status always consistent |
| 5 | 5 – Web services | Sanctum REST API, API Resources, status codes | SOAP: WSDL, SoapServer, SoapClient demo, Postman collection | Postman + SoapUI calls succeed |
| 6 | 6 – Localization & data | Seeders (users, 144 bookings, payments, maintenance), data consistency checks | Arabic translations (`messages`, `validation`, `auth`, ...), password pages, UI polish | Full Arabic UI, realistic demo data |
| 7 | 7 – Testing & docs | Feature tests (bookings, API, SOAP, payments) | Feature tests (RBAC, CRUD, localization), README, documentation set | 72 passing tests, documentation complete |

## Milestones
- End of week 1: design approved by the instructor.
- End of week 4: all web features working (internal demo).
- End of week 5: REST + SOAP demonstrated with Postman / SoapUI.
- End of week 7: final submission (code on GitHub, README, docs, test results).
