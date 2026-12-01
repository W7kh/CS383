<?php

namespace Database\Seeders;

use App\Models\Car;
use Illuminate\Database\Seeder;

/**
 * php artisan migrate:fresh --seed
 * The order matters: bookings need users and cars, payments need bookings.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            CarSeeder::class,
            CarImageSeeder::class,
            BookingSeeder::class,
            PaymentSeeder::class,
            MaintenanceSeeder::class,
        ]);

        // Make every car's status match its records (active rental -> rented, open repair -> maintenance).
        Car::all()->each->refreshStatus();
    }
}
