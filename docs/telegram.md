# Rentify Telegram Bot (bonus feature)

Users can use Rentify from **Telegram**: browse cars, check availability, book, follow and cancel bookings.
Staff can confirm or reject bookings with one tap. Everyone gets a message when something happens to a booking.

| | |
|---|---|
| Platform | Telegram Bot API (free; WhatsApp would need a Meta Business account and approval) |
| Code | `app/Services/Telegram/` (`TelegramClient`, `TelegramBot`, `TelegramNotifier`), `app/Http/Controllers/TelegramController.php` |
| Webhook | `POST /api/telegram/webhook` (secret header + `throttle:120,1`) |
| Local mode | `php artisan rentify:telegram-poll` (long polling, works with Laragon without a public address) |
| Tests | `tests/Feature/TelegramTest.php`: 16 tests, Telegram replaced by `Http::fake()` |
| Languages | English / Arabic, chosen from the language of the user's Telegram app |

## How it works

```mermaid
sequenceDiagram
    participant U as User (Telegram app)
    participant T as Telegram servers
    participant R as Rentify (Laravel)
    U->>T: /book 3 2026-12-20 2026-12-23
    alt production
        T->>R: POST /api/telegram/webhook (update JSON)
    else local (Laragon)
        R->>T: getUpdates (rentify:telegram-poll)
        T-->>R: update JSON
    end
    R->>R: TelegramBot → BookingService (lock + overlap check + price)
    R->>T: sendMessage("Booking created …")
    T->>U: reply
```

The bot does **not** have its own booking rules. It calls the same code as the website and the REST API:

- `BookingService::create()`: availability check inside `DB::transaction()` + `lockForUpdate()`, so a Telegram
  booking and a website booking for the same car cannot both succeed; the price is calculated on the server.
- `BookingPolicy` (`Gate::forUser($user)`): customers see/cancel only their own bookings; only staff confirm/reject.
- The same validation rules for dates (`after_or_equal:today`, `after:pickup_date`).
- Actions are written to the activity log with the user who did them (`… (Telegram)`).

## Connecting an account

Telegram does not know who you are on Rentify, so the account is linked once with a one-time code:

1. Log in on the website → side menu → **Connect Telegram**.
2. Rentify saves a random 40-character code on the user (`telegram_link_token`) and opens
   `https://t.me/<bot>?start=<code>`.
3. Telegram opens the bot and sends `/start <code>`. The bot finds the user by the code, saves the chat id
   (`telegram_chat_id`) and deletes the code, so it cannot be used again.
4. **Disconnect** on the website or `/unlink` in Telegram removes the link.

No password is ever typed into Telegram.

## Commands

| Command | Who | What it does |
|---|---|---|
| `/start`, `/help` | everyone | welcome and the list of commands for your role |
| `/cars` | everyone | available cars, cheapest first |
| `/car 3` | everyone | details of car #3 and a link to its page |
| `/available 2026-12-20 2026-12-23` | everyone | cars free in that period with the total price |
| `/book 3 2026-12-20 2026-12-23` | linked customer | creates a *pending* booking |
| `/mybookings` | linked user | your last 10 bookings |
| `/booking 12` | linked user | booking details + a button (Cancel, or Confirm/Reject for staff) |
| `/cancel 12` | linked user | cancel (same rule as the website: customers only while pending) |
| `/pending` | agent, admin | pending bookings, each with **Confirm** / **Reject** buttons |
| `/confirm 12`, `/reject 12` | agent, admin | decide on a pending booking |
| `/unlink` | linked user | disconnect Telegram |

## Notifications

Sent from `Booking` model events (`AppServiceProvider`), so they work for changes made on the website, API, SOAP or
in Telegram:

- **New booking** → every connected agent/admin, with Confirm / Reject buttons.
- **Status changed** (confirmed, rejected, picked up, returned, cancelled) → the customer.
- Nobody is notified about their own action, and messages use the recipient's language.

If `TELEGRAM_BOT_TOKEN` is empty nothing is sent and the website works as before. Telegram errors are logged
(`storage/logs`) and never break a booking.

## Setup

1. In Telegram, open **@BotFather** → `/newbot` → choose a name and a username ending in `bot`.
   BotFather replies with a token like `123456789:AA…`.
2. Put it in `.env`, then run `php artisan config:clear`:
   ```
   TELEGRAM_BOT_TOKEN=123456789:AA...
   TELEGRAM_BOT_USERNAME=YourRentifyBot      # without @
   TELEGRAM_WEBHOOK_SECRET=any-long-random-text
   ```
3. Run the database migration once: `php artisan migrate`
   (adds `telegram_chat_id`, `telegram_link_token`, `telegram_locale` to `users`).
4. **Local (Laragon):** keep this running in a terminal while you use the bot:
   ```
   php artisan rentify:telegram-poll
   ```
   It also registers the command menu (the `/` button in Telegram) in English and Arabic.
5. **Production (public HTTPS address):** `php artisan rentify:telegram-webhook` registers
   `APP_URL/api/telegram/webhook` with Telegram; `--delete` switches back to polling.
   A temporary public address for a demo can be made with `ngrok http 80` (included in Laragon):
   `php artisan rentify:telegram-webhook https://<id>.ngrok-free.app`.

> Links in bot messages use `APP_URL`, so with Laragon they only open on the same computer.
