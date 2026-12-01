<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Booking creation with double-booking prevention [Additional].
 * Used by the web BookingController (Phase 4) and the REST API (Phase 5).
 *
 * Why a transaction + lockForUpdate?
 * Two customers may press "Book" for the same car at the same moment. Without a lock, both
 * requests could check "no overlap" before either one inserts -> double booking.
 * lockForUpdate() locks the car row (SELECT ... FOR UPDATE) until the transaction commits,
 * so the second request waits, then sees the first booking and is rejected.
 */
class BookingService
{
    public function create(User $customer, Car $car, string $pickupDate, string $returnDate, ?User $createdBy = null, ?string $notes = null): Booking
    {
        $booking = DB::transaction(function () use ($customer, $car, $pickupDate, $returnDate, $createdBy, $notes) {
            // 1. Lock the car row for the rest of this transaction.
            $car = Car::whereKey($car->id)->lockForUpdate()->firstOrFail();

            if ($car->status === 'maintenance') {
                throw ValidationException::withMessages(['car_id' => __('messages.bookings.car_in_maintenance')]);
            }

            // 2. Check for an overlapping booking (rule in Booking::scopeOverlapping).
            if ($car->bookings()->overlapping($pickupDate, $returnDate)->exists()) {
                Log::warning('Double booking prevented', ['car_id' => $car->id, 'pickup' => $pickupDate, 'return' => $returnDate]);

                throw ValidationException::withMessages(['pickup_date' => __('messages.bookings.not_available')]);
            }

            // 3. Price is always calculated on the server, never taken from the form.
            $days = (int) Carbon::parse($pickupDate)->diffInDays(Carbon::parse($returnDate));

            // 4. Insert.
            return Booking::create([
                'user_id' => $customer->id,
                'car_id' => $car->id,
                'created_by' => $createdBy?->id,
                'pickup_date' => $pickupDate,
                'return_date' => $returnDate,
                'days' => $days,
                'total_price' => $days * $car->daily_price,
                'status' => 'pending',
                'notes' => $notes,
            ]);
        });

        ActivityLog::record('booking.created', "Booking #{$booking->id} for {$customer->email}, car #{$car->id}, {$pickupDate} to {$returnDate}");

        return $booking;
    }

    // Used by the API availability endpoint (Phase 5).
    public function isAvailable(Car $car, string $pickupDate, string $returnDate): bool
    {
        return $car->status !== 'maintenance'
            && ! $car->bookings()->overlapping($pickupDate, $returnDate)->exists();
    }
}
