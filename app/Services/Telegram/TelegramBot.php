<?php

namespace App\Services\Telegram;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Bonus feature: lets users interact with Rentify from Telegram.
 *
 * One "update" (a message or a button press) comes in from the webhook or from
 * `php artisan rentify:telegram-poll`, and the bot replies with TelegramClient.
 *
 * The bot reuses the website's rules, so nothing is duplicated:
 *   - BookingService  -> availability check, double-booking lock, server-side price
 *   - BookingPolicy   -> who may view / cancel / manage a booking
 *
 * Commands
 *   everyone:  /start /help /cars /car <id> /available <pickup> <return>
 *   linked:    /book <car> <pickup> <return> /mybookings /booking <id> /cancel <id> /unlink
 *   staff:     /pending /confirm <id> /reject <id>
 */
class TelegramBot
{
    private ?User $user = null;

    private string $chatId;

    public function __construct(private TelegramClient $telegram, private BookingService $bookings)
    {
    }

    public function handle(array $update): void
    {
        $message = $update['message'] ?? null;
        $callback = $update['callback_query'] ?? null;
        $from = $message['from'] ?? $callback['from'] ?? null;
        $chatId = $message['chat']['id'] ?? $callback['message']['chat']['id'] ?? null;

        if ($chatId === null || $from === null) {
            return;   // edited messages, channel posts, etc. are ignored
        }

        $this->chatId = (string) $chatId;
        $this->user = User::where('telegram_chat_id', $this->chatId)->first();

        // Reply in the language of the user's Telegram app (Arabic or English).
        $locale = str_starts_with($from['language_code'] ?? 'en', 'ar') ? 'ar' : 'en';
        $previousLocale = App::getLocale();
        App::setLocale($locale);
        if ($this->user && $this->user->telegram_locale !== $locale) {
            $this->user->forceFill(['telegram_locale' => $locale])->save();
        }

        // Log in as the linked user for this update, so ActivityLog records who did it.
        if ($this->user) {
            Auth::setUser($this->user);
        }

        try {
            if ($callback) {
                $this->telegram->answerCallbackQuery($callback['id']);
                $this->runCommand($callback['data'] ?? '');
            } elseif (isset($message['text'])) {
                $this->runCommand($message['text']);
            }
        } finally {
            App::setLocale($previousLocale);
            if ($this->user) {
                Auth::forgetUser();
            }
        }
    }

    // "/book 3 2026-12-10 2026-12-13" -> book(['3', '2026-12-10', '2026-12-13'])
    // Inline buttons send "confirm:5" -> confirm(['5']).
    private function runCommand(string $text): void
    {
        $parts = preg_split('/[\s:]+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $command = strtolower(ltrim(explode('@', $parts[0] ?? '')[0], '/'));   // "/cars@RentifyBot" -> "cars"
        $args = array_slice($parts, 1);

        match ($command) {
            'start' => $this->start($args[0] ?? null),
            'help' => $this->help(),
            'cars' => $this->cars(),
            'car' => $this->car($args),
            'available' => $this->available($args),
            'book' => $this->book($args),
            'mybookings' => $this->myBookings(),
            'booking' => $this->booking($args),
            'cancel' => $this->cancel($args),
            'pending' => $this->pending(),
            'confirm' => $this->decide($args, 'confirmed'),
            'reject' => $this->decide($args, 'rejected'),
            'unlink' => $this->unlink(),
            default => $this->reply(__('messages.telegram.unknown')),
        };
    }

    /* ------------------------------------------------------------------
     | Account linking
     * ------------------------------------------------------------------ */

    // "Connect Telegram" on the website opens t.me/<bot>?start=<token>, which sends "/start <token>".
    private function start(?string $token): void
    {
        if ($token) {
            $user = User::where('telegram_link_token', $token)->first();

            if (! $user) {
                $this->reply(__('messages.telegram.link_invalid'));

                return;
            }

            // One chat = one account: unlink this chat from any other account first.
            User::where('telegram_chat_id', $this->chatId)->whereKeyNot($user->id)
                ->update(['telegram_chat_id' => null]);

            $user->forceFill([
                'telegram_chat_id' => $this->chatId,
                'telegram_link_token' => null,
                'telegram_locale' => App::getLocale(),
            ])->save();

            $this->user = $user;
            Auth::setUser($user);
            ActivityLog::record('telegram.linked', "Telegram connected for {$user->email}");

            $this->reply(__('messages.telegram.linked', ['name' => e($user->name)]));
            $this->help();

            return;
        }

        $this->reply(__('messages.telegram.welcome', ['app' => e(config('app.name'))]));
        $this->help();
    }

    private function unlink(): void
    {
        if (! $this->requireUser()) {
            return;
        }

        $this->user->forceFill(['telegram_chat_id' => null])->save();
        ActivityLog::record('telegram.unlinked', "Telegram disconnected for {$this->user->email}");
        $this->reply(__('messages.telegram.unlinked'));
    }

    private function help(): void
    {
        $lines = [__('messages.telegram.help_public')];

        if (! $this->user) {
            $lines[] = __('messages.telegram.help_link', ['url' => e(route('dashboard'))]);
        } elseif ($this->isStaff()) {
            $lines[] = __('messages.telegram.help_staff');
        } else {
            $lines[] = __('messages.telegram.help_customer');
        }

        $this->reply(implode("\n\n", $lines), $this->mainKeyboard());
    }

    /* ------------------------------------------------------------------
     | Cars (public)
     * ------------------------------------------------------------------ */

    private function cars(): void
    {
        $cars = Car::with('category')->where('status', 'available')->orderBy('daily_price')->limit(15)->get();

        if ($cars->isEmpty()) {
            $this->reply(__('messages.telegram.no_cars'));

            return;
        }

        $lines = $cars->map(fn (Car $car) => $this->carLine($car));
        $this->reply('<b>'.__('messages.telegram.cars_title')."</b>\n\n".$lines->implode("\n")."\n\n".__('messages.telegram.cars_hint'));
    }

    private function car(array $args): void
    {
        $car = Car::with('category')->find((int) ($args[0] ?? 0));

        if (! $car) {
            $this->reply(__('messages.telegram.car_not_found'));

            return;
        }

        $this->reply(implode("\n", [
            "<b>#{$car->id} ".e("{$car->brand} {$car->model}")."</b> ({$car->manufacturing_year})",
            __('messages.cars.category').': '.e($car->category?->name ?? '-'),
            __('messages.telegram.price').': '.__('messages.cars.price_per_day', ['price' => number_format($car->daily_price, 2)]),
            __('messages.telegram.specs', [
                'seats' => $car->seats,
                'transmission' => e($car->transmission_type),
                'fuel' => e($car->fuel_type),
            ]),
            __('messages.cars.status').': '.__('messages.car_status.'.$car->status),
            $car->description ? "\n".e($car->description) : '',
            "\n".'<a href="'.e(route('cars.show', $car)).'">'.__('messages.telegram.open_website').'</a>',
            __('messages.telegram.book_hint', ['id' => $car->id]),
        ]));
    }

    // /available 2026-12-10 2026-12-13
    private function available(array $args): void
    {
        if (! $dates = $this->validateDates($args[0] ?? null, $args[1] ?? null)) {
            return;
        }
        [$pickup, $return] = $dates;

        $cars = Car::with('category')
            ->where('status', '!=', 'maintenance')
            ->availableBetween($pickup, $return)
            ->orderBy('daily_price')->limit(15)->get();

        if ($cars->isEmpty()) {
            $this->reply(__('messages.telegram.none_available', ['from' => $pickup, 'to' => $return]));

            return;
        }

        $days = (int) Carbon::parse($pickup)->diffInDays(Carbon::parse($return));
        $lines = $cars->map(fn (Car $car) => $this->carLine($car).' → <b>'.number_format($days * $car->daily_price, 2).' SAR</b>');

        $this->reply(
            '<b>'.__('messages.telegram.available_title', ['from' => $pickup, 'to' => $return, 'days' => $days])."</b>\n\n"
            .$lines->implode("\n")."\n\n"
            .__('messages.telegram.book_hint_dates', ['from' => $pickup, 'to' => $return])
        );
    }

    /* ------------------------------------------------------------------
     | Bookings (linked account)
     * ------------------------------------------------------------------ */

    // /book <car_id> <pickup> <return>
    private function book(array $args): void
    {
        if (! $this->requireUser()) {
            return;
        }

        if ($this->user->role !== 'customer') {
            $this->reply(__('messages.telegram.staff_book_on_website'));

            return;
        }

        if (count($args) < 3) {
            $this->reply(__('messages.telegram.book_usage'));

            return;
        }

        $car = Car::find((int) $args[0]);
        if (! $car) {
            $this->reply(__('messages.telegram.car_not_found'));

            return;
        }

        if (! $dates = $this->validateDates($args[1], $args[2])) {
            return;
        }

        try {
            $booking = $this->bookings->create($this->user, $car, $dates[0], $dates[1], null, 'Booked via Telegram');
        } catch (ValidationException $e) {
            $this->reply('⚠️ '.e(collect($e->errors())->flatten()->first()));

            return;
        }

        $this->reply(__('messages.telegram.booked')."\n\n".$this->bookingDetails($booking->load('car')));
    }

    private function myBookings(): void
    {
        if (! $this->requireUser()) {
            return;
        }

        $bookings = $this->user->bookings()->with('car')->latest()->limit(10)->get();

        if ($bookings->isEmpty()) {
            $this->reply(__('messages.telegram.no_bookings'));

            return;
        }

        $this->reply('<b>'.__('messages.nav.my_bookings')."</b>\n\n".$bookings->map(fn (Booking $b) => $this->bookingLine($b))->implode("\n")
            ."\n\n".__('messages.telegram.booking_hint'));
    }

    private function booking(array $args): void
    {
        if (! $booking = $this->findBooking($args, 'view')) {
            return;
        }

        $this->reply($this->bookingDetails($booking), $this->bookingButtons($booking));
    }

    private function cancel(array $args): void
    {
        if (! $booking = $this->findBooking($args, 'cancel')) {
            return;
        }

        // Same as BookingController::cancel on the website.
        $booking->update(['status' => 'cancelled']);
        ActivityLog::record('booking.cancelled', "Booking #{$booking->id} cancelled (Telegram)");

        $this->reply(__('messages.bookings.cancelled'));
    }

    /* ------------------------------------------------------------------
     | Staff (admin / agent)
     * ------------------------------------------------------------------ */

    private function pending(): void
    {
        if (! $this->requireStaff()) {
            return;
        }

        $bookings = Booking::with(['car', 'user'])->where('status', 'pending')->oldest('pickup_date')->limit(10)->get();

        if ($bookings->isEmpty()) {
            $this->reply(__('messages.telegram.no_pending'));

            return;
        }

        $this->reply('<b>'.__('messages.telegram.pending_title', ['count' => $bookings->count()]).'</b>');
        foreach ($bookings as $booking) {
            $this->reply($this->bookingDetails($booking), $this->bookingButtons($booking));
        }
    }

    // /confirm <id> and /reject <id> (also sent by the inline buttons). Same rules as the website.
    private function decide(array $args, string $newStatus): void
    {
        if (! $this->requireStaff() || ! $booking = $this->findBooking($args, 'manage')) {
            return;
        }

        if ($booking->status !== 'pending') {
            $this->reply(__('messages.bookings.invalid_transition'));

            return;
        }

        $booking->update(['status' => $newStatus]);
        $action = $newStatus === 'confirmed' ? 'confirmed' : 'rejected';
        ActivityLog::record("booking.{$action}", "Booking #{$booking->id} {$action} (Telegram)");

        $this->reply(__("messages.bookings.{$action}")." (#{$booking->id})");
    }

    /* ------------------------------------------------------------------
     | Helpers
     * ------------------------------------------------------------------ */

    private function reply(string $text, ?array $keyboard = null): void
    {
        $this->telegram->sendMessage($this->chatId, $text, $keyboard);
    }

    private function isStaff(): bool
    {
        return $this->user && in_array($this->user->role, ['admin', 'agent']);
    }

    private function requireUser(): bool
    {
        if ($this->user) {
            return true;
        }

        $this->reply(__('messages.telegram.not_linked', ['url' => e(route('dashboard'))]));

        return false;
    }

    private function requireStaff(): bool
    {
        if (! $this->requireUser()) {
            return false;
        }

        if (! $this->isStaff()) {
            $this->reply(__('messages.telegram.staff_only'));

            return false;
        }

        return true;
    }

    // Finds a booking by id and checks the BookingPolicy ability (view / cancel / manage).
    private function findBooking(array $args, string $ability): ?Booking
    {
        if (! $this->requireUser()) {
            return null;
        }

        $booking = Booking::with(['car', 'user'])->find((int) ($args[0] ?? 0));

        if (! $booking || ! Gate::forUser($this->user)->allows('view', $booking)) {
            $this->reply(__('messages.telegram.booking_not_found'));

            return null;
        }

        if (! Gate::forUser($this->user)->allows($ability, $booking)) {
            $this->reply(__('messages.telegram.not_allowed'));

            return null;
        }

        return $booking;
    }

    // Same date rules as the booking form: pickup today or later, return after pickup.
    private function validateDates(?string $pickup, ?string $return): ?array
    {
        $validator = Validator::make(
            ['pickup_date' => $pickup, 'return_date' => $return],
            [
                'pickup_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'return_date' => ['required', 'date_format:Y-m-d', 'after:pickup_date'],
            ],
            [],
            ['pickup_date' => __('messages.fields.pickup_date'), 'return_date' => __('messages.fields.return_date')],
        );

        if ($validator->fails()) {
            $this->reply('⚠️ '.e($validator->errors()->first())."\n\n".__('messages.telegram.date_hint'));

            return null;
        }

        return [$pickup, $return];
    }

    private function carLine(Car $car): string
    {
        return "<b>#{$car->id}</b> ".e("{$car->brand} {$car->model}")." ({$car->manufacturing_year}) – "
            .__('messages.cars.price_per_day', ['price' => number_format($car->daily_price, 2)]);
    }

    private function bookingLine(Booking $booking): string
    {
        return "<b>#{$booking->id}</b> ".e("{$booking->car->brand} {$booking->car->model}")
            .' · '.$booking->pickup_date->format('Y-m-d').' → '.$booking->return_date->format('Y-m-d')
            .' · '.__('messages.booking_status.'.$booking->status);
    }

    private function bookingDetails(Booking $booking): string
    {
        $lines = [
            '<b>'.__('messages.telegram.booking_title', ['id' => $booking->id]).'</b>',
            __('messages.bookings.car').': '.e("{$booking->car->brand} {$booking->car->model}"),
        ];

        if ($this->isStaff()) {
            $lines[] = __('messages.bookings.customer').': '.e($booking->user->name);
        }

        return implode("\n", array_merge($lines, [
            __('messages.fields.pickup_date').': '.$booking->pickup_date->format('Y-m-d'),
            __('messages.fields.return_date').': '.$booking->return_date->format('Y-m-d'),
            __('messages.bookings.days').': '.$booking->days,
            __('messages.bookings.total').': '.number_format($booking->total_price, 2),
            __('messages.bookings.status').': <b>'.__('messages.booking_status.'.$booking->status).'</b>',
        ]));
    }

    // Inline buttons under a booking, depending on what this user may do with it.
    private function bookingButtons(Booking $booking): ?array
    {
        $gate = Gate::forUser($this->user);
        $buttons = [];

        if ($booking->status === 'pending' && $gate->allows('manage', $booking)) {
            $buttons[] = ['text' => '✅ '.__('messages.telegram.btn_confirm'), 'callback_data' => "confirm:{$booking->id}"];
            $buttons[] = ['text' => '❌ '.__('messages.telegram.btn_reject'), 'callback_data' => "reject:{$booking->id}"];
        } elseif ($gate->allows('cancel', $booking)) {
            $buttons[] = ['text' => '🚫 '.__('messages.telegram.btn_cancel'), 'callback_data' => "cancel:{$booking->id}"];
        }

        return $buttons ? ['inline_keyboard' => [$buttons]] : null;
    }

    // Buttons under the typing area, so users don't have to remember the commands.
    private function mainKeyboard(): array
    {
        $rows = [['/cars', '/help']];

        if ($this->isStaff()) {
            $rows[] = ['/pending', '/mybookings'];
        } elseif ($this->user) {
            $rows[] = ['/mybookings'];
        }

        return ['keyboard' => $rows, 'resize_keyboard' => true];
    }
}
