<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Car>
 */
class CarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'brand' => fake()->randomElement(['Toyota', 'Hyundai', 'Kia', 'Nissan', 'Ford']),
            'model' => fake()->word(),
            'manufacturing_year' => fake()->numberBetween(2018, 2025),
            'registration_number' => strtoupper(fake()->unique()->bothify('#### ???')),
            'daily_price' => fake()->numberBetween(100, 900),
            'description' => fake()->sentence(),
            'transmission_type' => fake()->randomElement(['automatic', 'manual']),
            'fuel_type' => fake()->randomElement(['petrol', 'diesel', 'hybrid', 'electric']),
            'seats' => fake()->randomElement([4, 5, 7]),
            'status' => 'available',
        ];
    }
}
