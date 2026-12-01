<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * 22 realistic cars common in Saudi rental agencies. Their photos are added by CarImageSeeder;
 * the admin can replace them from the Manage Cars page.
 */
class CarSeeder extends Seeder
{
    public function run(): void
    {
        $id = Category::pluck('id', 'name');

        // [category, brand, model, year, daily price (SAR), transmission, fuel, seats, status]
        $cars = [
            ['Economy', 'Hyundai', 'Accent', 2024, 120, 'automatic', 'petrol', 5, 'available'],
            ['Economy', 'Kia', 'Pegas', 2023, 100, 'automatic', 'petrol', 5, 'available'],
            ['Economy', 'Nissan', 'Sunny', 2024, 115, 'automatic', 'petrol', 5, 'available'],
            ['Economy', 'Toyota', 'Yaris', 2023, 125, 'automatic', 'petrol', 5, 'available'],
            ['Economy', 'Suzuki', 'Dzire', 2022, 95, 'manual', 'petrol', 5, 'available'],
            ['Sedan', 'Toyota', 'Camry', 2024, 220, 'automatic', 'petrol', 5, 'available'],
            ['Sedan', 'Hyundai', 'Elantra', 2024, 170, 'automatic', 'petrol', 5, 'available'],
            ['Sedan', 'Kia', 'K5', 2023, 190, 'automatic', 'petrol', 5, 'available'],
            ['Sedan', 'Honda', 'Accord', 2023, 230, 'automatic', 'hybrid', 5, 'available'],
            ['Sedan', 'Nissan', 'Altima', 2022, 180, 'automatic', 'petrol', 5, 'maintenance'],
            ['SUV', 'Toyota', 'Land Cruiser', 2024, 650, 'automatic', 'petrol', 7, 'available'],
            ['SUV', 'Hyundai', 'Tucson', 2024, 260, 'automatic', 'petrol', 5, 'available'],
            ['SUV', 'Nissan', 'Patrol', 2023, 600, 'automatic', 'petrol', 7, 'available'],
            ['SUV', 'Toyota', 'RAV4', 2024, 280, 'automatic', 'hybrid', 5, 'available'],
            ['SUV', 'Chevrolet', 'Tahoe', 2023, 550, 'automatic', 'petrol', 8, 'available'],
            ['SUV', 'Ford', 'Explorer', 2022, 400, 'automatic', 'petrol', 7, 'maintenance'],
            ['Luxury', 'Mercedes-Benz', 'E-Class', 2024, 850, 'automatic', 'petrol', 5, 'available'],
            ['Luxury', 'BMW', '5 Series', 2023, 800, 'automatic', 'petrol', 5, 'available'],
            ['Luxury', 'Lexus', 'ES 350', 2024, 700, 'automatic', 'hybrid', 5, 'available'],
            ['Luxury', 'Lucid', 'Air', 2024, 1200, 'automatic', 'electric', 5, 'available'],
            ['Van', 'Toyota', 'Hiace', 2023, 350, 'manual', 'diesel', 12, 'available'],
            ['Van', 'Hyundai', 'Staria', 2024, 380, 'automatic', 'diesel', 11, 'available'],
        ];

        foreach ($cars as $i => [$category, $brand, $model, $year, $price, $transmission, $fuel, $seats, $status]) {
            Car::create([
                'category_id' => $id[$category],
                'brand' => $brand,
                'model' => $model,
                'manufacturing_year' => $year,
                // Saudi-style plate: 4 digits + 3 letters, unique per car
                'registration_number' => sprintf('%04d %s', 1001 + $i, ['ABJ', 'DRS', 'KLM', 'NHT', 'SAU'][$i % 5]),
                'daily_price' => $price,
                'description' => "{$year} {$brand} {$model} with {$seats} seats, ".($transmission === 'automatic' ? 'automatic' : 'manual')." transmission and {$fuel} engine.",
                'transmission_type' => $transmission,
                'fuel_type' => $fuel,
                'seats' => $seats,
                'status' => $status,
            ]);
        }
    }
}
