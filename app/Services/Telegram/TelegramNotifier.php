<?php

namespace App\Services\Telegram;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\App;

/**
 * Push notifications to users who connected Telegram.
 * Called from Booking model events (AppServiceProvider), so it works no matter where the
 * change happens: website, REST API, SOAP or the Telegram bot itself.
 *
 * The person who made the change is not notified about their own action.
 */
class TelegramNotifier
{
    public function __construct(private TelegramClient $telegram)
    {
    }

    // New booking -> every connected admin/agent, with Confirm / Reject buttons.
    public function bookingCreated(Booking $booking): void
    {
        if (! $this->telegram->enabled()) {
            return;
        }

        $staff = User::whereIn('role', ['admin', 'agent'])
            ->whereNotNull('telegram_chat_id')
            ->whereKeyNot(auth()->id() ?? 0)
            ->get();

        foreach ($staff as $user) {
            $this->inLocale($user, function () use ($user, $booking) {
                $this->telegram->sendMessage($user->telegram_chat_id, implode("\n", [
                    '🆕 <b>'.__('messages.telegram.notify_new', ['id' => $booking->id]).'</b>',
                    __('messages.bookings.customer').': '.e($booking->user->name),
                    __('messages.bookings.car').': '.e("{$booking->car->brand} {$booking->car->model}"),
                    $booking->pickup_date->format('Y-m-d').' → '.$booking->return_date->format('Y-m-d')
                        .' · '.number_format($booking->total_price, 2).' SAR',
                ]), ['inline_keyboard' => [[
                    ['text' => '✅ '.__('messages.telegram.btn_confirm'), 'callback_data' => "confirm:{$booking->id}"],
                    ['text' => '❌ '.__('messages.telegram.btn_reject'), 'callback_data' => "reject:{$booking->id}"],
                ]]]);
            });
        }
    }

    // Status changed (confirmed, rejected, active, completed, cancelled) -> the customer.
    public function bookingStatusChanged(Booking $booking): void
    {
        $customer = $booking->user;

        if (! $this->telegram->enabled() || ! $customer?->telegram_chat_id || auth()->id() === $customer->id) {
            return;
        }

        $this->inLocale($customer, function () use ($customer, $booking) {
            $this->telegram->sendMessage($customer->telegram_chat_id, __('messages.telegram.notify_status', [
                'id' => $booking->id,
                'car' => e("{$booking->car->brand} {$booking->car->model}"),
                'status' => __('messages.booking_status.'.$booking->status),
            ]));
        });
    }

    // Write the message in the recipient's language, then switch back.
    private function inLocale(User $user, callable $callback): void
    {
        $previous = App::getLocale();
        App::setLocale($user->telegram_locale ?: 'en');

        try {
            $callback();
        } finally {
            App::setLocale($previous);
        }
    }
}
