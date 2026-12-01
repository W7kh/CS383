<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Economy', 'description' => 'Small, fuel-efficient cars for city driving.'],
            ['name' => 'Sedan', 'description' => 'Comfortable family sedans.'],
            ['name' => 'SUV', 'description' => 'Spacious sport utility vehicles for family trips and desert roads.'],
            ['name' => 'Luxury', 'description' => 'Premium cars for business and special occasions.'],
            ['name' => 'Van', 'description' => 'Large vehicles for groups of up to 12 people.'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
