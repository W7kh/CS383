<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Record-level authorization for bookings [Course: Lecture 06].
 * Laravel finds this policy automatically (App\Models\Booking -> App\Policies\BookingPolicy).
 * Controllers call: Gate::authorize('view', $booking);  -> 403 if false.
 */
class BookingPolicy
{
    // Admins and agents see every booking; customers see only their own.
    public function view(User $user, Booking $booking): bool
    {
        return in_array($user->role, ['admin', 'agent']) || $booking->user_id === $user->id;
    }

    // Customers may cancel only their OWN booking and only while it is still pending.
    public function cancel(User $user, Booking $booking): bool
    {
        if (in_array($user->role, ['admin', 'agent'])) {
            return in_array($booking->status, ['pending', 'confirmed']);
        }

        return $booking->user_id === $user->id && $booking->status === 'pending';
    }

    // A customer may report a bank transfer for their OWN booking once it is confirmed,
    // as long as something is still owed (verified payments + transfers waiting for verification).
    public function pay(User $user, Booking $booking): bool
    {
        return $user->role === 'customer'
            && $booking->user_id === $user->id
            && $booking->isPayable()
            && $booking->balance() - $booking->pendingAmount() > 0;
    }

    // Confirm / reject / pickup / return are staff actions.
    public function manage(User $user, Booking $booking): bool
    {
        return in_array($user->role, ['admin', 'agent']);
    }
}
