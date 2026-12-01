<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Category;
use Illuminate\Http\Request;

/**
 * Public "Our Fleet" pages: browse, search and filter cars, and view car details.
 * Open to guests, customers and agents.
 */
class CarCatalogController extends Controller
{
    public function index(Request $request)
    {
        // Filters are optional; invalid values return the form with errors.
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'transmission' => ['nullable', 'in:automatic,manual'],
            'fuel' => ['nullable', 'in:petrol,diesel,hybrid,electric'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'pickup_date' => ['nullable', 'date', 'after_or_equal:today', 'required_with:return_date'],
            'return_date' => ['nullable', 'date', 'after:pickup_date', 'required_with:pickup_date'],
        ]);

        // Cars under maintenance are hidden; rented cars may still be free for other dates.
        $query = Car::with('category')->where('status', '!=', 'maintenance');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', "%{$search}%")->orWhere('model', 'like', "%{$search}%");
            });
        }
        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }
        if (! empty($filters['transmission'])) {
            $query->where('transmission_type', $filters['transmission']);
        }
        if (! empty($filters['fuel'])) {
            $query->where('fuel_type', $filters['fuel']);
        }
        if (! empty($filters['max_price'])) {
            $query->where('daily_price', '<=', $filters['max_price']);
        }

        // With dates: only cars that have no overlapping booking (scope in the Car model).
        if (! empty($filters['pickup_date'])) {
            $query->availableBetween($filters['pickup_date'], $filters['return_date']);
        } else {
            $query->where('status', 'available');
        }

        $cars = $query->orderBy('daily_price')->paginate(9)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('cars.index', compact('cars', 'categories'));
    }

    public function show(Car $car)
    {
        $car->load('category');

        // Related cars from the same category for the bottom of the page.
        $related = Car::with('category')
            ->where('category_id', $car->category_id)
            ->where('id', '!=', $car->id)
            ->where('status', 'available')
            ->take(3)
            ->get();

        return view('cars.show', compact('car', 'related'));
    }
}
