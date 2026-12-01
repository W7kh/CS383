<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_browse_available_cars_only(): void
    {
        Car::factory()->create(['brand' => 'Hyundai', 'status' => 'available']);
        Car::factory()->create(['brand' => 'Fordmaint', 'status' => 'maintenance']);

        $this->get('/cars')->assertOk()->assertSee('Hyundai')->assertDontSee('Fordmaint');
    }

    public function test_filters_by_transmission_and_price(): void
    {
        Car::factory()->create(['brand' => 'Cheapauto', 'transmission_type' => 'automatic', 'daily_price' => 100]);
        Car::factory()->create(['brand' => 'Priceyauto', 'transmission_type' => 'automatic', 'daily_price' => 900]);
        Car::factory()->create(['brand' => 'Cheapmanual', 'transmission_type' => 'manual', 'daily_price' => 100]);

        $this->get('/cars?transmission=automatic&max_price=200')
            ->assertOk()
            ->assertSee('Cheapauto')
            ->assertDontSee('Priceyauto')
            ->assertDontSee('Cheapmanual');
    }

    public function test_date_search_hides_cars_with_overlapping_bookings(): void
    {
        $booked = Car::factory()->create(['brand' => 'Bookedcar']);
        $free = Car::factory()->create(['brand' => 'Freecar']);
        $cancelled = Car::factory()->create(['brand' => 'Cancelledcar']);

        $from = now()->addDays(10)->toDateString();
        $to = now()->addDays(14)->toDateString();

        Booking::factory()->create(['car_id' => $booked->id, 'status' => 'confirmed',
            'pickup_date' => now()->addDays(12), 'return_date' => now()->addDays(16)]);
        // A cancelled booking must NOT block the car.
        Booking::factory()->create(['car_id' => $cancelled->id, 'status' => 'cancelled',
            'pickup_date' => now()->addDays(10), 'return_date' => now()->addDays(14)]);

        $this->get("/cars?pickup_date={$from}&return_date={$to}")
            ->assertOk()
            ->assertSee('Freecar')
            ->assertSee('Cancelledcar')
            ->assertDontSee('Bookedcar');
    }

    public function test_back_to_back_booking_is_not_an_overlap(): void
    {
        $car = Car::factory()->create(['brand' => 'Backtoback']);
        // Existing booking ends exactly when the new one starts.
        Booking::factory()->create(['car_id' => $car->id, 'status' => 'confirmed',
            'pickup_date' => now()->addDays(5), 'return_date' => now()->addDays(10)]);

        $this->assertTrue(
            Car::availableBetween(now()->addDays(10)->toDateString(), now()->addDays(12)->toDateString())->whereKey($car->id)->exists()
        );
    }

    public function test_invalid_dates_are_rejected(): void
    {
        $this->get('/cars?pickup_date='.now()->subDay()->toDateString().'&return_date='.now()->toDateString())
            ->assertSessionHasErrors('pickup_date');
    }

    public function test_car_details_page(): void
    {
        $car = Car::factory()->create(['brand' => 'Detailcar', 'seats' => 7]);

        $this->get("/cars/{$car->id}")->assertOk()->assertSee('Detailcar')->assertSee($car->category->name);
    }
}
