<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Realistic booking history for the last ~10 months and the next month.
 *  - Bookings of the same car never overlap (we walk forward through time per car).
 *  - The status matches the dates: past -> completed / cancelled / rejected,
 *    covering today -> active, future -> pending / confirmed.
 *  - Cars that are currently in maintenance only get past bookings.
 * mt_srand() makes the "random" data the same every time the seeder runs.
 */
class BookingSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(383);

        $customers = User::where('role', 'customer')->pluck('id')->all();
        $agents = User::where('role', 'agent')->pluck('id')->all();
        $today = today();
        $lastPickup = $today->copy()->addDays(30);

        foreach (Car::orderBy('id')->get() as $car) {
            $cursor = $today->copy()->subDays(mt_rand(260, 300));

            while (true) {
                $pickup = $cursor->copy()->addDays(mt_rand(20, 60));   // gap since the previous rental
                $days = mt_rand(1, 7);
                $return = $pickup->copy()->addDays($days);

                if ($pickup->gt($lastPickup)) {
                    break;
                }
                if ($car->status === 'maintenance' && $return->gt($today)) {
                    break;   // car is in the workshop now: history only
                }

                $booking = new Booking([
                    'user_id' => $customers[array_rand($customers)],
                    'car_id' => $car->id,
                    'created_by' => mt_rand(1, 100) <= 35 ? $agents[array_rand($agents)] : null,
                    'pickup_date' => $pickup,
                    'return_date' => $return,
                    'days' => $days,
                    'total_price' => $days * $car->daily_price,
                    'status' => $this->statusFor($pickup, $return, $today),
                ]);

                // The request was made 1-14 days before pickup (never in the future).
                $createdAt = $pickup->copy()->subDays(mt_rand(1, 14))->setTime(mt_rand(8, 21), mt_rand(0, 59));
                $booking->created_at = $createdAt->min(now());
                $booking->updated_at = $booking->created_at;
                $booking->save();

                $cursor = $return;
            }
        }
    }

    private function statusFor($pickup, $return, $today): string
    {
        if ($return->lte($today)) {
            $roll = mt_rand(1, 100);

            return $roll <= 80 ? 'completed' : ($roll <= 92 ? 'cancelled' : 'rejected');
        }

        if ($pickup->lte($today)) {
            return 'active';                       // the car is out right now
        }

        return mt_rand(0, 1) ? 'confirmed' : 'pending';
    }
}
