<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function day(int $offset): string
    {
        return now()->addDays($offset)->toDateString();
    }

    // ---- authentication ----

    public function test_login_returns_a_sanctum_token(): void
    {
        $user = User::factory()->create(['email' => 'sara@example.com', 'password' => 'secret123']);

        $response = $this->postJson('/api/v1/login', ['email' => 'sara@example.com', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email', 'role']]);

        // The token works on a protected endpoint.
        $this->withToken($response->json('token'))->getJson('/api/v1/my-bookings')->assertOk();
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_login_with_wrong_password_returns_401(): void
    {
        User::factory()->create(['email' => 'sara@example.com']);

        $this->postJson('/api/v1/login', ['email' => 'sara@example.com', 'password' => 'wrong'])->assertUnauthorized();
        $this->postJson('/api/v1/login', ['email' => 'not-an-email'])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('API Token')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_protected_endpoints_require_a_token(): void
    {
        $this->getJson('/api/v1/my-bookings')->assertUnauthorized();
        $this->postJson('/api/v1/bookings', [])->assertUnauthorized();
        $this->getJson('/api/v1/bookings/1')->assertUnauthorized();
    }

    // ---- public car endpoints ----

    public function test_cars_list_and_details(): void
    {
        $car = Car::factory()->create(['brand' => 'Toyota', 'daily_price' => 200]);
        Car::factory()->create(['status' => 'maintenance']);

        $this->getJson('/api/v1/cars')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.brand', 'Toyota')
            ->assertJsonStructure(['data' => [['id', 'brand', 'model', 'category' => ['id', 'name'], 'daily_price', 'status']], 'links', 'meta']);

        $this->getJson("/api/v1/cars/{$car->id}")->assertOk()->assertJsonPath('data.id', $car->id);
        $this->getJson('/api/v1/cars/99999')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_availability_endpoint(): void
    {
        $car = Car::factory()->create(['daily_price' => 100]);
        Booking::factory()->create(['car_id' => $car->id, 'status' => 'confirmed', 'pickup_date' => $this->day(5), 'return_date' => $this->day(8)]);

        $this->getJson("/api/v1/cars/{$car->id}/availability?pickup_date={$this->day(1)}&return_date={$this->day(4)}")
            ->assertOk()
            ->assertJson(['available' => true, 'days' => 3, 'total_price' => 300]);

        $this->getJson("/api/v1/cars/{$car->id}/availability?pickup_date={$this->day(6)}&return_date={$this->day(9)}")
            ->assertOk()
            ->assertJson(['available' => false]);

        $this->getJson("/api/v1/cars/{$car->id}/availability?pickup_date={$this->day(6)}&return_date={$this->day(2)}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('return_date');
    }

    // ---- bookings ----

    public function test_customer_creates_a_booking_via_api(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $car = Car::factory()->create(['daily_price' => 250]);
        Sanctum::actingAs($customer);

        $this->postJson('/api/v1/bookings', ['car_id' => $car->id, 'pickup_date' => $this->day(2), 'return_date' => $this->day(4)])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.days', 2)
            ->assertJsonPath('data.total_price', 500)
            ->assertJsonPath('data.customer.id', $customer->id);

        // Same dates again -> 422 (double booking)
        $this->postJson('/api/v1/bookings', ['car_id' => $car->id, 'pickup_date' => $this->day(3), 'return_date' => $this->day(5)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pickup_date');

        $this->getJson('/api/v1/my-bookings')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_customer_cannot_view_someone_elses_booking(): void
    {
        $booking = Booking::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));

        $this->getJson("/api/v1/bookings/{$booking->id}")->assertForbidden();
    }

    public function test_owner_and_agent_can_view_a_booking(): void
    {
        $booking = Booking::factory()->create();

        Sanctum::actingAs($booking->user);
        $this->getJson("/api/v1/bookings/{$booking->id}")->assertOk()->assertJsonPath('data.id', $booking->id);

        Sanctum::actingAs(User::factory()->create(['role' => 'agent']));
        $this->getJson("/api/v1/bookings/{$booking->id}")->assertOk();
    }
}
