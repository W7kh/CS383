<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CarResource;
use App\Models\Car;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Public car endpoints (no token needed).
 */
class CarController extends Controller
{
    // GET /api/v1/cars?category_id=&transmission=&fuel=&max_price=&page=
    public function index(Request $request)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'transmission' => ['nullable', 'in:automatic,manual'],
            'fuel' => ['nullable', 'in:petrol,diesel,hybrid,electric'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $query = Car::with('category')->where('status', 'available');

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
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

        // A paginated resource collection adds "links" and "meta" (page info) automatically.
        return CarResource::collection($query->orderBy('daily_price')->paginate(10)->withQueryString());
    }

    // GET /api/v1/cars/{car}  -> 200, or 404 JSON if the id does not exist (route model binding)
    public function show(Car $car)
    {
        return new CarResource($car->load('category'));
    }

    // GET /api/v1/cars/{car}/availability?pickup_date=2026-12-10&return_date=2026-12-13
    public function availability(Request $request, Car $car, BookingService $bookingService)
    {
        $data = $request->validate([
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['required', 'date', 'after:pickup_date'],
        ]);

        $days = (int) Carbon::parse($data['pickup_date'])->diffInDays(Carbon::parse($data['return_date']));

        return response()->json([
            'car_id' => $car->id,
            'pickup_date' => $data['pickup_date'],
            'return_date' => $data['return_date'],
            'available' => $bookingService->isAvailable($car, $data['pickup_date'], $data['return_date']),
            'days' => $days,
            'total_price' => round($days * (float) $car->daily_price, 2),
        ]);
    }
}
