<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Car;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Admin car management - resource controller [Course]
 * (php artisan make:controller Admin/CarController --resource --model=Car)
 * Protected by the route group ['auth', 'role:admin'] in routes/web.php.
 */
class CarController extends Controller
{
    public function index(Request $request)
    {
        // ?trashed=1 shows soft-deleted cars so they can be restored.
        $query = $request->boolean('trashed') ? Car::onlyTrashed() : Car::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $cars = $query->with('category')->latest()->paginate(10)->withQueryString();

        return view('admin.cars.index', compact('cars'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.cars.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validateCar($request);

        if ($request->hasFile('image')) {
            // Saved in storage/app/public/cars, served through the public/storage link.
            $data['image'] = $request->file('image')->store('cars', 'public');
        }

        $car = Car::create($data);
        ActivityLog::record('car.created', "Created car #{$car->id} {$car->brand} {$car->model} ({$car->registration_number})");

        return redirect()->route('admin.cars.index')->with('success', __('messages.flash.created'));
    }

    public function edit(Car $car)
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.cars.edit', compact('car', 'categories'));
    }

    public function update(Request $request, Car $car)
    {
        $data = $this->validateCar($request, $car);

        if ($request->hasFile('image')) {
            if ($car->image) {
                Storage::disk('public')->delete($car->image);
            }
            $data['image'] = $request->file('image')->store('cars', 'public');
        }

        $car->update($data);
        ActivityLog::record('car.updated', "Updated car #{$car->id} {$car->brand} {$car->model}");

        return redirect()->route('admin.cars.index')->with('success', __('messages.flash.updated'));
    }

    // Soft delete: the row stays in the database with deleted_at set, so it can be restored.
    public function destroy(Car $car)
    {
        if ($car->status === 'rented') {
            return back()->with('error', __('messages.cars.cannot_delete_rented'));
        }

        $car->delete();
        ActivityLog::record('car.deleted', "Deleted car #{$car->id} {$car->brand} {$car->model}");

        return redirect()->route('admin.cars.index')->with('success', __('messages.flash.deleted'));
    }

    // The route uses ->withTrashed() so {car} can resolve a soft-deleted car.
    public function restore(Car $car)
    {
        $car->restore();
        ActivityLog::record('car.restored', "Restored car #{$car->id} {$car->brand} {$car->model}");

        return redirect()->route('admin.cars.index')->with('success', __('messages.flash.restored'));
    }

    // Validation shared by store() and update() [Course: Lecture 06].
    private function validateCar(Request $request, ?Car $car = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'manufacturing_year' => ['required', 'integer', 'between:1990,'.(date('Y') + 1)],
            // unique, but ignore the car being edited (and include soft-deleted cars in the check)
            'registration_number' => ['required', 'string', 'max:20', Rule::unique('cars')->ignore($car?->id)],
            'daily_price' => ['required', 'numeric', 'min:1', 'max:100000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'transmission_type' => ['required', 'in:automatic,manual'],
            'fuel_type' => ['required', 'in:petrol,diesel,hybrid,electric'],
            'seats' => ['required', 'integer', 'between:2,15'],
            'status' => ['required', 'in:available,rented,maintenance'],
        ]);
    }
}
