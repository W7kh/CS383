<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Category;

/**
 * Public landing page (built from the PrimeDrive template's index.html).
 */
class HomeController extends Controller
{
    public function index()
    {
        $featuredCars = Car::with('category')
            ->where('status', 'available')
            ->latest()
            ->take(6)
            ->get();

        $categories = Category::withCount('cars')->orderBy('name')->take(4)->get();

        return view('home', compact('featuredCars', 'categories'));
    }
}
