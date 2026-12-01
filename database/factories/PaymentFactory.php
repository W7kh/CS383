<?php

namespace Database\Factories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'amount' => fake()->numberBetween(100, 2000),
            'payment_method' => fake()->randomElement(['cash', 'card', 'bank_transfer']),
            'payment_status' => 'paid',
            'payment_date' => now(),
        ];
    }
}
