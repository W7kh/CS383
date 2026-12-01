<?php

namespace Database\Factories;

use App\Models\Car;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $pickup = now()->addDays(fake()->numberBetween(1, 30))->startOfDay();
        $days = fake()->numberBetween(1, 7);

        return [
            'user_id' => User::factory(),
            'car_id' => Car::factory(),
            'pickup_date' => $pickup,
            'return_date' => $pickup->copy()->addDays($days),
            'days' => $days,
            'total_price' => $days * 200,
            'status' => 'pending',
        ];
    }
}
