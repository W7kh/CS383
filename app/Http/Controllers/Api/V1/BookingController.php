<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Booking endpoints - protected by auth:sanctum (Authorization: Bearer <token>).
 * The same BookingService and BookingPolicy as the website are reused.
 */
class BookingController extends Controller
{
    // POST /api/v1/bookings  -> 201 Created | 422 validation / car not available | 401 no token
    public function store(Request $request, BookingService $bookingService)
    {
        $user = $request->user();
        $isStaff = in_array($user->role, ['admin', 'agent']);

        $rules = [
            'car_id' => ['required', Rule::exists('cars', 'id')->whereNull('deleted_at')],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['required', 'date', 'after:pickup_date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
        if ($isStaff) {
            $rules['user_id'] = ['required', Rule::exists('users', 'id')->where('role', 'customer')->whereNull('deleted_at')];
        }
        $data = $request->validate($rules);

        $booking = $bookingService->create(
            $isStaff ? User::findOrFail($data['user_id']) : $user,
            Car::findOrFail($data['car_id']),
            $data['pickup_date'],
            $data['return_date'],
            $isStaff ? $user : null,
            $data['notes'] ?? null,
        );

        return (new BookingResource($booking->load('car.category', 'user')))
            ->response()
            ->setStatusCode(201);
    }

    // GET /api/v1/bookings/{booking}  -> 200 | 403 someone else's booking | 404
    public function show(Booking $booking)
    {
        Gate::authorize('view', $booking);

        return new BookingResource($booking->load('car.category', 'user', 'payments'));
    }

    // GET /api/v1/my-bookings  -> the logged-in user's own bookings
    public function myBookings(Request $request)
    {
        $bookings = $request->user()->bookings()->with('car.category')->latest()->paginate(10);

        return BookingResource::collection($bookings);
    }
}
