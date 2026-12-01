<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $agent;
    private Car $car;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->agent = User::factory()->create(['role' => 'agent']);
        $this->car = Car::factory()->create(['daily_price' => 150]);
    }

    private function day(int $offset): string
    {
        return now()->addDays($offset)->toDateString();
    }

    private function book(User $user, int $from, int $to, array $extra = [])
    {
        return $this->actingAs($user)->post('/bookings', array_merge([
            'car_id' => $this->car->id,
            'pickup_date' => $this->day($from),
            'return_date' => $this->day($to),
        ], $extra));
    }

    // ---- creation, price, validation ----

    public function test_customer_books_a_car_and_price_is_calculated_on_the_server(): void
    {
        // total_price sent by a malicious form is ignored
        $this->book($this->customer, 2, 5, ['total_price' => 1, 'status' => 'confirmed'])->assertRedirect();

        $booking = Booking::first();
        $this->assertSame($this->customer->id, $booking->user_id);
        $this->assertSame(3, $booking->days);
        $this->assertEquals(450, $booking->total_price);   // 3 days x 150
        $this->assertSame('pending', $booking->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking.created']);
    }

    public function test_date_validation(): void
    {
        $this->book($this->customer, -1, 2)->assertSessionHasErrors('pickup_date');   // past pickup
        $this->book($this->customer, 5, 5)->assertSessionHasErrors('return_date');    // return = pickup
        $this->book($this->customer, 5, 3)->assertSessionHasErrors('return_date');    // return before pickup

        $this->assertSame(0, Booking::count());
    }

    public function test_double_booking_is_prevented(): void
    {
        $this->book($this->customer, 5, 10)->assertRedirect();

        $other = User::factory()->create(['role' => 'customer']);
        $this->book($other, 7, 12)->assertSessionHasErrors('pickup_date');   // overlaps the end
        $this->book($other, 3, 6)->assertSessionHasErrors('pickup_date');    // overlaps the start
        $this->book($other, 6, 8)->assertSessionHasErrors('pickup_date');    // inside

        $this->assertSame(1, Booking::count());
    }

    public function test_back_to_back_and_after_cancellation_bookings_are_allowed(): void
    {
        $this->book($this->customer, 5, 10);
        $this->book($this->customer, 10, 12)->assertSessionHasNoErrors();    // starts the day the first ends

        Booking::first()->update(['status' => 'cancelled']);
        $other = User::factory()->create(['role' => 'customer']);
        $this->book($other, 6, 8)->assertSessionHasNoErrors();               // cancelled booking no longer blocks

        $this->assertSame(3, Booking::count());
    }

    public function test_car_in_maintenance_cannot_be_booked(): void
    {
        $this->car->update(['status' => 'maintenance']);

        $this->book($this->customer, 2, 4)->assertSessionHasErrors('car_id');
    }

    public function test_agent_books_on_behalf_of_a_customer(): void
    {
        $this->book($this->agent, 2, 4, ['user_id' => $this->customer->id])->assertRedirect();

        $booking = Booking::first();
        $this->assertSame($this->customer->id, $booking->user_id);
        $this->assertSame($this->agent->id, $booking->created_by);

        // the chosen user must be a customer
        $this->book($this->agent, 6, 8, ['user_id' => $this->agent->id])->assertSessionHasErrors('user_id');
    }

    // ---- authorization ----

    public function test_customer_cannot_see_or_cancel_another_customers_booking(): void
    {
        $booking = Booking::factory()->create(['car_id' => $this->car->id]);   // belongs to someone else

        $this->actingAs($this->customer)->get("/bookings/{$booking->id}")->assertForbidden();
        $this->actingAs($this->customer)->patch("/bookings/{$booking->id}/cancel")->assertForbidden();
        $this->actingAs($this->customer)->get('/bookings')->assertDontSee("#{$booking->id}");

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_customer_can_cancel_own_pending_booking_only(): void
    {
        $booking = Booking::factory()->create(['user_id' => $this->customer->id, 'car_id' => $this->car->id]);

        $this->actingAs($this->customer)->patch("/bookings/{$booking->id}/cancel")->assertRedirect();
        $this->assertSame('cancelled', $booking->fresh()->status);

        $confirmed = Booking::factory()->create(['user_id' => $this->customer->id, 'status' => 'confirmed']);
        $this->actingAs($this->customer)->patch("/bookings/{$confirmed->id}/cancel")->assertForbidden();
    }

    public function test_customer_cannot_use_staff_actions(): void
    {
        $booking = Booking::factory()->create(['user_id' => $this->customer->id]);

        $this->actingAs($this->customer)->patch("/bookings/{$booking->id}/confirm")->assertForbidden();
        $this->actingAs($this->customer)->get('/payments')->assertForbidden();
        $this->actingAs($this->customer)->get('/maintenances')->assertForbidden();
    }

    // ---- workflow ----

    public function test_full_workflow_confirm_pickup_return(): void
    {
        $booking = Booking::factory()->create(['user_id' => $this->customer->id, 'car_id' => $this->car->id]);

        $this->actingAs($this->agent)->patch("/bookings/{$booking->id}/confirm");
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->actingAs($this->agent)->patch("/bookings/{$booking->id}/pickup");
        $this->assertSame('active', $booking->fresh()->status);
        $this->assertSame('rented', $this->car->fresh()->status);

        $this->actingAs($this->agent)->patch("/bookings/{$booking->id}/return");
        $this->assertSame('completed', $booking->fresh()->status);
        $this->assertSame('available', $this->car->fresh()->status);
    }

    public function test_return_with_damage_creates_maintenance_record(): void
    {
        $booking = Booking::factory()->create(['car_id' => $this->car->id, 'status' => 'active']);
        $this->car->update(['status' => 'rented']);

        $this->actingAs($this->agent)->patch("/bookings/{$booking->id}/return", [
            'damage_description' => 'Scratched rear bumper',
            'damage_cost' => 350,
        ]);

        $this->assertSame('completed', $booking->fresh()->status);
        $this->assertSame('maintenance', $this->car->fresh()->status);
        $this->assertDatabaseHas('maintenances', ['car_id' => $this->car->id, 'status' => 'in_progress', 'cost' => 350]);
    }

    public function test_invalid_status_transitions_are_refused(): void
    {
        $booking = Booking::factory()->create(['car_id' => $this->car->id]);   // pending

        $this->actingAs($this->agent)->patch("/bookings/{$booking->id}/pickup")->assertSessionHas('error');
        $this->actingAs($this->agent)->patch("/bookings/{$booking->id}/return")->assertSessionHas('error');
        $this->assertSame('pending', $booking->fresh()->status);

        $this->actingAs($this->agent)->patch("/bookings/{$booking->id}/reject");
        $this->assertSame('rejected', $booking->fresh()->status);
        $this->actingAs($this->agent)->patch("/bookings/{$booking->id}/confirm")->assertSessionHas('error');
    }

    public function test_booking_pages_render(): void
    {
        $booking = Booking::factory()->create(['user_id' => $this->customer->id, 'car_id' => $this->car->id]);

        $this->actingAs($this->customer)->get("/bookings/{$booking->id}")->assertOk()->assertSee($this->car->model);
        $this->actingAs($this->customer)->get('/bookings')->assertOk();
        $this->actingAs($this->customer)->get("/cars/{$this->car->id}")->assertOk()->assertSee('name="pickup_date"', false);
        $this->actingAs($this->agent)->get('/bookings/create')->assertOk()->assertSee('name="user_id"', false);
    }
}
