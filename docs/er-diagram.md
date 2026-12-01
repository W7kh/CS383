# Database Design & ER Diagram

MySQL 8 database `rentify`. Laravel conventions (Lecture 05): plural snake_case table names, auto-increment `id`,
`timestamps()` on every table, foreign keys named `<singular_parent>_id` with real foreign-key constraints.

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : "books (user_id)"
    USERS ||--o{ BOOKINGS : "creates for customer (created_by)"
    USERS ||--o{ PAYMENTS : "records (recorded_by)"
    USERS ||--o{ ACTIVITY_LOGS : performs
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "API tokens"
    CATEGORIES ||--o{ CARS : groups
    CARS ||--o{ BOOKINGS : "is booked in"
    CARS ||--o{ MAINTENANCES : has
    BOOKINGS ||--o{ PAYMENTS : "is paid by"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin | agent | customer"
        string phone "nullable"
        timestamp deleted_at "soft delete"
    }
    CATEGORIES {
        bigint id PK
        string name UK
        text description "nullable"
    }
    CARS {
        bigint id PK
        bigint category_id FK
        string brand
        string model
        smallint manufacturing_year
        string registration_number UK
        decimal daily_price
        text description "nullable"
        string image "nullable"
        enum transmission_type "automatic | manual"
        enum fuel_type "petrol | diesel | hybrid | electric"
        tinyint seats
        enum status "available | rented | maintenance"
        timestamp deleted_at "soft delete"
    }
    BOOKINGS {
        bigint id PK
        bigint user_id FK "customer"
        bigint car_id FK
        bigint created_by FK "agent/admin, nullable"
        date pickup_date
        date return_date
        int days
        decimal total_price
        enum status "pending | confirmed | active | completed | cancelled | rejected"
        text notes "nullable"
        timestamp deleted_at "soft delete"
    }
    PAYMENTS {
        bigint id PK
        bigint booking_id FK
        decimal amount
        enum payment_method "cash | card | bank_transfer"
        enum payment_status "pending | paid | refunded | rejected"
        date payment_date "nullable"
        string reference "bank transfer ref, nullable"
        bigint recorded_by FK "nullable"
    }
    MAINTENANCES {
        bigint id PK
        bigint car_id FK
        text description
        decimal cost
        date maintenance_date
        enum status "in_progress | completed"
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK "nullable"
        string action
        text description "nullable"
        string ip_address "nullable"
    }
```
(`id`, `created_at`, `updated_at` exist on every table; Laravel's own tables — `sessions`, `cache`, `jobs`,
`password_reset_tokens`, `personal_access_tokens` — are not detailed.)

## Foreign keys and delete rules

| Foreign key | On delete | Why |
|---|---|---|
| `cars.category_id → categories` | **restrict** | A category in use cannot disappear (the controller shows a friendly message first). |
| `bookings.user_id → users` | **restrict** | Booking history is financial data and must never be silently erased. |
| `bookings.car_id → cars` | **restrict** | Same reason. |
| `bookings.created_by → users` | set null | The booking stays even if the agent's account is removed. |
| `payments.booking_id → bookings` | **restrict** | Payments are financial history. |
| `payments.recorded_by → users` | set null | Keep the payment, lose only the recorder link. (For a customer bank transfer this is the customer.) |
| `maintenances.car_id → cars` | **cascade** | A maintenance record is meaningless without its car. |
| `activity_logs.user_id → users` | set null | Keep the log entry. |

Users, cars and bookings use **soft deletes** (`deleted_at`), so in practice rows are hidden, not removed, and
the restrict rules protect against accidental hard deletes.

## Indexes
- `users.email`, `cars.registration_number`, `categories.name`: unique.
- `bookings (car_id, pickup_date, return_date)`: speeds up the overlapping-booking query.

## Eloquent relationships

| Model | Relationships |
|---|---|
| User | hasMany `bookings`, `createdBookings` (created_by), `recordedPayments`, `activityLogs` |
| Category | hasMany `cars` |
| Car | belongsTo `category`; hasMany `bookings`, `maintenances` |
| Booking | belongsTo `user`, `car` (both `withTrashed`), `creator`; hasMany `payments` |
| Payment | belongsTo `booking`, `recorder` |
| Maintenance | belongsTo `car` (`withTrashed`) |
| ActivityLog | belongsTo `user` |
