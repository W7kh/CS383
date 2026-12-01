# Rentify REST API (v1)

**Base URL:** `http://rental-management-system.test/api/v1`
**Format:** JSON. Always send `Accept: application/json` (and `Content-Type: application/json` for POST).
**Authentication:** Laravel Sanctum personal access tokens. Get a token from `POST /login`, then send it as
`Authorization: Bearer <token>`.

> **Course note (Lecture 08):** the lecture demonstrates Laravel Passport (OAuth2). Lecture 08 also names
> Sanctum; we use Sanctum because it is lighter (simple tokens, no OAuth server) and it is Laravel 13's
> default API authentication. In Laravel 13, `routes/api.php` does not exist by default; it was created with
> `php artisan install:api`, which also installed Sanctum and the `personal_access_tokens` table.

A ready-made Postman collection is in [`postman/Rentify.postman_collection.json`](postman/Rentify.postman_collection.json)
(the Login request saves the token automatically).

## Endpoints

| Method | URL | Auth | Description | Success | Errors |
|---|---|---|---|---|---|
| POST | `/login` | – | Get a token (max 6 attempts/minute) | 200 | 401, 422, 429 |
| GET | `/cars` | – | Available cars, paginated (10). Filters: `category_id`, `transmission`, `fuel`, `max_price`, `page` | 200 | 422 |
| GET | `/cars/{id}` | – | One car | 200 | 404 |
| GET | `/cars/{id}/availability?pickup_date=&return_date=` | – | Is the car free for these dates? + price | 200 | 404, 422 |
| POST | `/logout` | Bearer | Revoke the current token | 200 | 401 |
| POST | `/bookings` | Bearer | Create a booking (status `pending`) | 201 | 401, 422 |
| GET | `/bookings/{id}` | Bearer | One booking (customers: own only) | 200 | 401, 403, 404 |
| GET | `/my-bookings` | Bearer | The logged-in user's bookings, paginated | 200 | 401 |

### Status codes used
`200` OK · `201` Created · `401` not logged in / wrong password · `403` not your booking (BookingPolicy) ·
`404` not found · `422` validation error or car not available · `429` too many login attempts.

## Examples (cURL, real responses)

### Login
```bash
curl -X POST http://rental-management-system.test/api/v1/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"customer@rentify.test","password":"password"}'
```
```json
{"token":"1|MxtJGl2ANAdCKXMHTRMVzAqIDq7d1Bt1M5EuIfeL670b9015","token_type":"Bearer",
 "user":{"id":3,"name":"Customer User","email":"customer@rentify.test","role":"customer"}}
```
Wrong password → `401 {"message":"Invalid email or password."}`

### Car details
```bash
curl http://rental-management-system.test/api/v1/cars/6 -H "Accept: application/json"
```
```json
{"data":{"id":6,"brand":"Toyota","model":"Camry","manufacturing_year":2024,"registration_number":"1006 ABJ",
 "category":{"id":2,"name":"Sedan"},"daily_price":220,"transmission_type":"automatic","fuel_type":"petrol",
 "seats":5,"status":"available","description":"2024 Toyota Camry with 5 seats, automatic transmission and petrol engine.",
 "image_url":"http://rental-management-system.test/images/car-placeholder.svg"}}
```

### Availability
```bash
curl "http://rental-management-system.test/api/v1/cars/6/availability?pickup_date=2026-12-11&return_date=2026-12-14" \
  -H "Accept: application/json"
```
```json
{"car_id":6,"pickup_date":"2026-12-11","return_date":"2026-12-14","available":true,"days":3,"total_price":660}
```

### Create a booking
Customers book for themselves. Agents/admins must also send `user_id` (the customer).
```bash
curl -X POST http://rental-management-system.test/api/v1/bookings \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer 1|MxtJGl2..." \
  -d '{"car_id":6,"pickup_date":"2026-12-11","return_date":"2026-12-14"}'
```
`201 Created`
```json
{"data":{"id":3,"status":"pending","pickup_date":"2026-12-11","return_date":"2026-12-14","days":3,"total_price":660,
 "notes":null,"car":{"id":6,"brand":"Toyota","model":"Camry","...":"..."},
 "customer":{"id":3,"name":"Customer User","email":"customer@rentify.test"},"created_at":"2026-12-01T17:20:42+00:00"}}
```
Same dates again → `422`
```json
{"message":"The car is already booked for some of these dates. Please choose other dates.",
 "errors":{"pickup_date":["The car is already booked for some of these dates. Please choose other dates."]}}
```
`total_price` and `days` are always calculated on the server; values sent by the client are ignored.

### Without a token / after logout
```json
{"message":"Unauthenticated."}
```
`401`
