<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function validCarData(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->id,
            'brand' => 'Toyota',
            'model' => 'Camry',
            'manufacturing_year' => 2024,
            'registration_number' => '1234 ABC',
            'daily_price' => 220,
            'transmission_type' => 'automatic',
            'fuel_type' => 'petrol',
            'seats' => 5,
            'status' => 'available',
        ], $overrides);
    }

    public function test_admin_can_list_cars(): void
    {
        Car::factory()->create(['brand' => 'Lexus']);

        $this->actingAs($this->admin)->get('/admin/cars')->assertOk()->assertSee('Lexus');
    }

    public function test_admin_can_create_a_car_with_a_photo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->post('/admin/cars', $this->validCarData(['image' => UploadedFile::fake()->image('camry.jpg')]))
            ->assertRedirect('/admin/cars');

        $car = Car::first();
        $this->assertSame('Camry', $car->model);
        Storage::disk('public')->assertExists($car->image);
        $this->assertDatabaseHas('activity_logs', ['action' => 'car.created']);
    }

    public function test_car_validation_errors(): void
    {
        Car::factory()->create(['registration_number' => '1234 ABC']);

        $this->actingAs($this->admin)
            ->post('/admin/cars', $this->validCarData(['brand' => '', 'daily_price' => -5, 'fuel_type' => 'water']))
            ->assertSessionHasErrors(['brand', 'daily_price', 'fuel_type', 'registration_number']);

        $this->assertSame(1, Car::count());
    }

    public function test_admin_can_update_a_car(): void
    {
        $car = Car::factory()->create();

        $this->actingAs($this->admin)
            ->put("/admin/cars/{$car->id}", $this->validCarData([
                'registration_number' => $car->registration_number,   // same plate is allowed for the same car
                'daily_price' => 999,
            ]))
            ->assertRedirect('/admin/cars');

        $this->assertEquals(999, $car->fresh()->daily_price);
    }

    public function test_delete_is_soft_and_car_can_be_restored(): void
    {
        $car = Car::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/cars/{$car->id}")->assertRedirect('/admin/cars');
        $this->assertSoftDeleted($car);

        // A deleted car disappears from the public catalog...
        $this->get("/cars/{$car->id}")->assertNotFound();

        $this->actingAs($this->admin)->patch("/admin/cars/{$car->id}/restore")->assertRedirect('/admin/cars');
        $this->assertNotSoftDeleted($car);
    }

    public function test_rented_car_cannot_be_deleted(): void
    {
        $car = Car::factory()->create(['status' => 'rented']);

        $this->actingAs($this->admin)->delete("/admin/cars/{$car->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($car);
    }

    public function test_agents_and_customers_cannot_manage_cars(): void
    {
        $car = Car::factory()->create();

        foreach (['agent', 'customer'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/admin/cars')->assertForbidden();
            $this->actingAs($user)->post('/admin/cars', $this->validCarData())->assertForbidden();
            $this->actingAs($user)->delete("/admin/cars/{$car->id}")->assertForbidden();
        }

        $this->assertNotSoftDeleted($car);
    }

    public function test_category_with_cars_cannot_be_deleted(): void
    {
        $car = Car::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/categories/{$car->category_id}")->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $car->category_id]);

        $empty = Category::factory()->create();
        $this->actingAs($this->admin)->delete("/admin/categories/{$empty->id}")->assertRedirect('/admin/categories');
        $this->assertDatabaseMissing('categories', ['id' => $empty->id]);
    }
}
