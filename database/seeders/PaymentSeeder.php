<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Payments that fit each booking's status:
 *  completed -> paid in full on pickup day
 *  active    -> paid in full, or a 50% deposit
 *  confirmed -> 30% deposit on some bookings
 *  cancelled -> some had a deposit that was refunded
 *  pending / rejected -> no payment
 */
class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(384);

        $agents = User::where('role', 'agent')->pluck('id')->all();
        $methods = ['cash', 'card', 'card', 'bank_transfer'];   // card is the most common

        foreach (Booking::orderBy('id')->get() as $booking) {
            $total = (float) $booking->total_price;

            $payment = match ($booking->status) {
                'completed' => [$total, 'paid', $booking->pickup_date],
                'active' => mt_rand(0, 1) ? [$total, 'paid', $booking->pickup_date] : [round($total * 0.5, 2), 'paid', $booking->pickup_date],
                'confirmed' => mt_rand(0, 1) ? [round($total * 0.3, 2), 'paid', $booking->created_at] : null,
                'cancelled' => mt_rand(1, 100) <= 30 ? [round($total * 0.3, 2), 'refunded', $booking->created_at] : null,
                default => null,
            };

            if ($payment === null) {
                // Some confirmed bookings without a deposit: the customer reported a bank transfer
                // that an agent still has to verify (status pending, recorded by the customer).
                if ($booking->status === 'confirmed' && mt_rand(1, 100) <= 60) {
                    $this->pendingTransfer($booking);
                }

                continue;
            }

            [$amount, $status, $date] = $payment;

            $record = new Payment([
                'booking_id' => $booking->id,
                'amount' => $amount,
                'payment_method' => $methods[array_rand($methods)],
                'payment_status' => $status,
                'payment_date' => $date->toDateString(),
                'recorded_by' => $agents[array_rand($agents)],
            ]);
            $record->created_at = $date->copy()->setTime(12, 0);
            $record->updated_at = $record->created_at;
            $record->save();
        }
    }

    private function pendingTransfer(Booking $booking): void
    {
        $date = $booking->created_at->copy()->addDay()->min(now());

        $record = new Payment([
            'booking_id' => $booking->id,
            'amount' => $booking->total_price,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'pending',
            'payment_date' => $date->toDateString(),
            'reference' => 'TRX-'.$date->format('Ymd').'-'.str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT),
            'recorded_by' => $booking->user_id,
        ]);
        $record->created_at = $date;
        $record->updated_at = $date;
        $record->save();
    }
}
