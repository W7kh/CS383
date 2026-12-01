<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Maintenance;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->create(['role' => 'agent']);
    }

    public function test_agent_records_a_payment(): void
    {
        $booking = Booking::factory()->create(['status' => 'confirmed', 'total_price' => 600]);

        $this->actingAs($this->agent)->post('/payments', [
            'booking_id' => $booking->id, 'amount' => 400, 'payment_method' => 'card',
            'payment_status' => 'paid', 'payment_date' => now()->toDateString(),
        ])->assertRedirect("/bookings/{$booking->id}");

        $payment = Payment::first();
        $this->assertSame($this->agent->id, $payment->recorded_by);
        $this->assertEquals(200, $booking->balance());
    }

    public function test_payment_cannot_exceed_balance_or_be_for_pending_booking(): void
    {
        $booking = Booking::factory()->create(['status' => 'confirmed', 'total_price' => 300]);
        $this->actingAs($this->agent)->post('/payments', [
            'booking_id' => $booking->id, 'amount' => 301, 'payment_method' => 'cash',
            'payment_status' => 'paid', 'payment_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $pending = Booking::factory()->create(['status' => 'pending']);
        $this->actingAs($this->agent)->post('/payments', [
            'booking_id' => $pending->id, 'amount' => 10, 'payment_method' => 'cash',
            'payment_status' => 'paid', 'payment_date' => now()->toDateString(),
        ])->assertSessionHas('error');

        $this->assertSame(0, Payment::count());
    }

    public function test_paid_payment_requires_a_date(): void
    {
        $booking = Booking::factory()->create(['status' => 'confirmed']);

        $this->actingAs($this->agent)->post('/payments', [
            'booking_id' => $booking->id, 'amount' => 10, 'payment_method' => 'cash', 'payment_status' => 'paid',
        ])->assertSessionHasErrors('payment_date');
    }

    public function test_refund_removes_payment_from_revenue(): void
    {
        $payment = Payment::factory()->create(['amount' => 500, 'payment_status' => 'paid']);

        $this->actingAs($this->agent)->put("/payments/{$payment->id}", [
            'payment_method' => $payment->payment_method, 'payment_status' => 'refunded', 'payment_date' => now()->toDateString(),
        ]);

        $this->assertSame('refunded', $payment->fresh()->payment_status);
        $this->assertEquals(0, $payment->booking->paidAmount());
    }

    public function test_payments_pages_render(): void
    {
        $payment = Payment::factory()->create();

        $this->actingAs($this->agent)->get('/payments')->assertOk()->assertSee(number_format($payment->amount, 2));
        $this->actingAs($this->agent)->get('/payments/create')->assertOk();
        $this->actingAs($this->agent)->get("/payments/{$payment->id}/edit")->assertOk();
    }

    public function test_maintenance_sets_and_clears_car_status(): void
    {
        $car = Car::factory()->create();

        $this->actingAs($this->agent)->post('/maintenances', [
            'car_id' => $car->id, 'description' => 'Oil change', 'cost' => 150,
            'maintenance_date' => now()->toDateString(), 'status' => 'in_progress',
        ])->assertRedirect('/maintenances');
        $this->assertSame('maintenance', $car->fresh()->status);

        $maintenance = Maintenance::first();
        $this->actingAs($this->agent)->patch("/maintenances/{$maintenance->id}/complete");
        $this->assertSame('completed', $maintenance->fresh()->status);
        $this->assertSame('available', $car->fresh()->status);
    }

    public function test_car_stays_in_maintenance_while_another_record_is_open(): void
    {
        $car = Car::factory()->create(['status' => 'maintenance']);
        $first = Maintenance::create(['car_id' => $car->id, 'description' => 'Brakes', 'cost' => 100, 'maintenance_date' => now(), 'status' => 'in_progress']);
        Maintenance::create(['car_id' => $car->id, 'description' => 'Tyres', 'cost' => 100, 'maintenance_date' => now(), 'status' => 'in_progress']);

        $this->actingAs($this->agent)->patch("/maintenances/{$first->id}/complete");

        $this->assertSame('maintenance', $car->fresh()->status);
    }

    public function test_rented_car_cannot_enter_maintenance(): void
    {
        $car = Car::factory()->create(['status' => 'rented']);

        $this->actingAs($this->agent)->post('/maintenances', [
            'car_id' => $car->id, 'description' => 'Check', 'cost' => 0,
            'maintenance_date' => now()->toDateString(), 'status' => 'in_progress',
        ])->assertSessionHas('error');

        $this->assertSame(0, Maintenance::count());
    }

    public function test_maintenance_pages_render(): void
    {
        $maintenance = Maintenance::create(['car_id' => Car::factory()->create()->id, 'description' => 'Wash', 'cost' => 20, 'maintenance_date' => now(), 'status' => 'completed']);

        $this->actingAs($this->agent)->get('/maintenances')->assertOk()->assertSee('Wash');
        $this->actingAs($this->agent)->get('/maintenances/create')->assertOk();
        $this->actingAs($this->agent)->get("/maintenances/{$maintenance->id}/edit")->assertOk();
    }
}
