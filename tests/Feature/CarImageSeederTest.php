<?php

namespace Tests\Feature;

use App\Models\Car;
use Database\Seeders\CarImageSeeder;
use Database\Seeders\CarSeeder;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarImageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seeded_car_gets_its_photo(): void
    {
        Storage::fake('public');
        $this->seed([CategorySeeder::class, CarSeeder::class, CarImageSeeder::class]);

        $this->assertSame(0, Car::whereNull('image')->count());
        Car::all()->each(fn (Car $car) => Storage::disk('public')->assertExists($car->image));
        $this->assertSame('cars/toyota-land-cruiser.jpg', Car::where('model', 'Land Cruiser')->value('image'));
    }

    public function test_an_uploaded_photo_is_not_overwritten(): void
    {
        Storage::fake('public');
        $this->seed([CategorySeeder::class, CarSeeder::class]);
        Car::where('model', 'Camry')->update(['image' => 'cars/my-own-upload.jpg']);

        $this->seed(CarImageSeeder::class);

        $this->assertSame('cars/my-own-upload.jpg', Car::where('model', 'Camry')->value('image'));
    }
}
