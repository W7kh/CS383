<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_statistics_and_chart_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Car::factory()->count(3)->create();
        Car::factory()->create(['status' => 'maintenance']);
        $booking = Booking::factory()->create(['status' => 'pending']);
        Payment::factory()->create(['booking_id' => $booking->id, 'amount' => 1234.50, 'payment_status' => 'paid']);

        $response = $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $response->assertViewHas('stats', function (array $stats) {
            return $stats['total_cars'] === 5          // 4 + 1 created by the booking factory
                && $stats['unavailable_cars'] === 1
                && $stats['pending_bookings'] === 1
                && (float) $stats['revenue'] === 1234.5;
        });
        $response->assertViewHas('revenueChart', fn ($chart) => count($chart['labels']) === 12 && end($chart['data']) == 1234.5);
        $response->assertSee('revenueChart', false)->assertSee('chart.umd.min.js', false);
    }

    public function test_customer_dashboard_shows_only_own_bookings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $mine = Booking::factory()->create(['user_id' => $customer->id, 'status' => 'completed']);
        $other = Booking::factory()->create();

        $this->actingAs($customer)->get('/customer/dashboard')
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 1 && $stats['completed'] === 1)
            ->assertSee($mine->car->model)
            ->assertViewHas('history', fn ($history) => $history->pluck('id')->all() === [$mine->id]);
    }

    public function test_agent_dashboard_counts(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        Booking::factory()->create(['status' => 'pending', 'created_by' => $agent->id]);
        Booking::factory()->create(['status' => 'confirmed', 'pickup_date' => now()->subDay(), 'return_date' => now()->addDays(2)]);

        $this->actingAs($agent)->get('/agent/dashboard')
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['managed'] === 1 && $s['pending'] === 1 && $s['awaiting_pickup'] === 1);
    }

    public function test_admin_can_create_user_with_role_and_change_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Agent', 'email' => 'agent2@example.com', 'role' => 'agent',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/admin/users');

        $user = User::where('email', 'agent2@example.com')->first();
        $this->assertSame('agent', $user->role);

        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'New Agent', 'email' => 'agent2@example.com', 'role' => 'customer',
        ])->assertRedirect('/admin/users');

        $this->assertSame('customer', $user->fresh()->role);
    }

    public function test_admin_cannot_delete_or_demote_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertSessionHas('error');
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'customer',
        ])->assertSessionHas('error');

        $this->assertNotSoftDeleted($admin);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);

        $this->actingAs($agent)->get('/admin/users')->assertForbidden();
        $this->actingAs($agent)->get('/admin/activity-logs')->assertForbidden();
    }
}
