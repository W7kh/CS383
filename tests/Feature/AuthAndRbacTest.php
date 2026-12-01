<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_landing_page_uses_template_layout_in_english(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('bootstrap.min.css', false)
            ->assertSee('css/rentify.css', false)
            ->assertSee('Cars For All Your Needs');
    }

    public function test_language_switch_turns_page_rtl_in_arabic(): void
    {
        $this->get('/lang/ar')->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('bootstrap.rtl.min.css', false)
            ->assertSee('سيارات لكل احتياجاتك');
    }

    public function test_unknown_locale_returns_404(): void
    {
        $this->get('/lang/fr')->assertNotFound();
    }

    public function test_registration_always_creates_a_customer(): void
    {
        // A malicious visitor tries to register as admin.
        $this->post('/register', [
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect('/dashboard');

        $this->assertSame('customer', User::where('email', 'sara@example.com')->first()->role);
    }

    public function test_login_redirects_each_role_to_its_dashboard(): void
    {
        foreach (['admin', 'agent', 'customer'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/dashboard')->assertRedirect("/{$role}/dashboard");
            $this->actingAs($user)->get("/{$role}/dashboard")->assertOk();
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_wrong_role_gets_403(): void
    {
        $this->actingAs($this->userWithRole('customer'))->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->userWithRole('agent'))->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->userWithRole('admin'))->get('/customer/dashboard')->assertForbidden();
    }

    public function test_gates(): void
    {
        $this->assertTrue(Gate::forUser($this->userWithRole('agent'))->allows('manage-bookings'));
        $this->assertFalse(Gate::forUser($this->userWithRole('customer'))->allows('manage-bookings'));
        $this->assertFalse(Gate::forUser($this->userWithRole('agent'))->allows('manage-fleet'));
    }

    public function test_booking_policy_protects_other_customers_records(): void
    {
        $owner = $this->userWithRole('customer');
        $stranger = $this->userWithRole('customer');
        $agent = $this->userWithRole('agent');

        $car = Car::create([
            'category_id' => Category::create(['name' => 'Sedan'])->id,
            'brand' => 'Toyota', 'model' => 'Camry', 'manufacturing_year' => 2024,
            'registration_number' => 'ABC-1234', 'daily_price' => 150,
            'transmission_type' => 'automatic', 'fuel_type' => 'petrol', 'seats' => 5,
        ]);

        $booking = Booking::create([
            'user_id' => $owner->id, 'car_id' => $car->id,
            'pickup_date' => now()->addDay(), 'return_date' => now()->addDays(3),
            'days' => 2, 'total_price' => 300,
        ])->refresh();

        $this->assertTrue($owner->can('view', $booking));
        $this->assertFalse($stranger->can('view', $booking));
        $this->assertTrue($agent->can('view', $booking));

        $this->assertTrue($owner->can('cancel', $booking));      // own + pending
        $this->assertFalse($stranger->can('cancel', $booking));

        $booking->update(['status' => 'confirmed']);
        $this->assertFalse($owner->can('cancel', $booking));     // no longer pending
    }
}
