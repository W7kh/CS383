<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Maintenance;
use Illuminate\Database\Seeder;

/**
 * Maintenance history:
 *  - completed services in the past for several cars
 *  - one damage repair linked to a returned booking
 *  - an in-progress record for every car whose status is 'maintenance'
 */
class MaintenanceSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(385);

        $services = [
            ['Oil and filter change', 180],
            ['Front brake pads replacement', 450],
            ['Four new tyres', 1600],
            ['Air-conditioning service and gas refill', 350],
            ['Battery replacement', 420],
            ['Periodic 20,000 km service', 750],
            ['Windshield chip repair', 200],
        ];

        // Completed services for 10 cars
        foreach (Car::inRandomOrder(385)->take(10)->get() as $car) {
            foreach (range(1, mt_rand(1, 2)) as $i) {
                [$description, $cost] = $services[array_rand($services)];
                $this->record($car->id, $description, $cost, today()->subDays(mt_rand(15, 280)), 'completed');
            }
        }

        // A damage report from a returned booking
        $returned = Booking::where('status', 'completed')->orderBy('return_date')->first();
        if ($returned) {
            $this->record(
                $returned->car_id,
                "Damage reported on return of booking #{$returned->id}: scratched rear bumper",
                650,
                $returned->return_date,
                'completed'
            );
        }

        // Cars currently in the workshop
        foreach (Car::where('status', 'maintenance')->get() as $car) {
            $this->record($car->id, 'Engine warning light - diagnostics and repair', 900, today()->subDays(mt_rand(1, 4)), 'in_progress');
        }
    }

    private function record(int $carId, string $description, float $cost, $date, string $status): void
    {
        $maintenance = new Maintenance([
            'car_id' => $carId,
            'description' => $description,
            'cost' => $cost,
            'maintenance_date' => $date->toDateString(),
            'status' => $status,
        ]);
        $maintenance->created_at = $date->copy()->setTime(9, 0);
        $maintenance->updated_at = $maintenance->created_at;
        $maintenance->save();
    }
}
