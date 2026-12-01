<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // {{ $records->links() }} renders Bootstrap 5 pagination markup.
        Paginator::useBootstrapFive();

        // Gates [Course: Lecture 06] - simple yes/no permissions not tied to one record.
        Gate::define('manage-bookings', fn (User $user) => in_array($user->role, ['admin', 'agent']));
        Gate::define('manage-fleet', fn (User $user) => $user->role === 'admin');
        Gate::define('view-reports', fn (User $user) => $user->role === 'admin');

        // Bonus feature: Telegram notifications for bookings (does nothing when no bot token is set).
        Booking::created(fn (Booking $booking) => app(TelegramNotifier::class)->bookingCreated($booking));
        Booking::updated(function (Booking $booking) {
            if ($booking->wasChanged('status')) {
                app(TelegramNotifier::class)->bookingStatusChanged($booking);
            }
        });
    }
}
