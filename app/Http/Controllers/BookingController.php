<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Maintenance;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Bookings for all roles.
 *   - index / create / store / show / cancel : any logged-in user (customers see only their own).
 *   - confirm / reject / pickup / return     : staff (route group role:admin,agent + BookingPolicy::manage).
 *
 * Status flow:  pending -> confirmed -> active -> completed
 *               pending -> rejected     pending|confirmed -> cancelled
 */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookingService)
    {
    }

    private function isStaff(): bool
    {
        return in_array(auth()->user()->role, ['admin', 'agent']);
    }

    public function index(Request $request)
    {
        // Customers: only their own bookings. Staff: all bookings.
        $query = $this->isStaff() ? Booking::query() : auth()->user()->bookings();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($this->isStaff() && $request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('car', fn ($c) => $c->where('brand', 'like', "%{$search}%")->orWhere('model', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->with(['user', 'car'])->latest()->paginate(10)->withQueryString();

        return view('bookings.index', compact('bookings'));
    }

    public function create(Request $request)
    {
        $cars = Car::where('status', '!=', 'maintenance')->orderBy('brand')->orderBy('model')->get();
        $customers = $this->isStaff() ? User::where('role', 'customer')->orderBy('name')->get() : collect();
        $selectedCar = $request->integer('car_id');

        return view('bookings.create', compact('cars', 'customers', 'selectedCar'));
    }

    public function store(Request $request)
    {
        $rules = [
            'car_id' => ['required', Rule::exists('cars', 'id')->whereNull('deleted_at')],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['required', 'date', 'after:pickup_date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
        if ($this->isStaff()) {
            // Agents/admins book on behalf of a customer.
            $rules['user_id'] = ['required', Rule::exists('users', 'id')->where('role', 'customer')->whereNull('deleted_at')];
        }

        $data = $request->validate($rules);

        if ($this->isStaff()) {
            $customer = User::findOrFail($data['user_id']);
            $createdBy = auth()->user();
        } elseif (auth()->user()->role === 'customer') {
            $customer = auth()->user();
            $createdBy = null;
        } else {
            abort(403);
        }

        // Availability check + insert inside a locked transaction (throws a validation error on overlap).
        $booking = $this->bookingService->create(
            $customer,
            Car::findOrFail($data['car_id']),
            $data['pickup_date'],
            $data['return_date'],
            $createdBy,
            $data['notes'] ?? null,
        );

        return redirect()->route('bookings.show', $booking)->with('success', __('messages.bookings.created'));
    }

    public function show(Booking $booking)
    {
        // Policy: customers may only open their own booking -> 403 otherwise.
        Gate::authorize('view', $booking);

        $booking->load(['user', 'car.category', 'creator', 'payments']);

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Booking $booking)
    {
        Gate::authorize('cancel', $booking);   // own + pending for customers

        $booking->update(['status' => 'cancelled']);
        ActivityLog::record('booking.cancelled', "Booking #{$booking->id} cancelled");

        return back()->with('success', __('messages.bookings.cancelled'));
    }

    public function confirm(Booking $booking)
    {
        Gate::authorize('manage', $booking);
        $this->requireStatus($booking, 'pending');

        $booking->update(['status' => 'confirmed']);
        ActivityLog::record('booking.confirmed', "Booking #{$booking->id} confirmed");

        return back()->with('success', __('messages.bookings.confirmed'));
    }

    public function reject(Booking $booking)
    {
        Gate::authorize('manage', $booking);
        $this->requireStatus($booking, 'pending');

        $booking->update(['status' => 'rejected']);
        ActivityLog::record('booking.rejected', "Booking #{$booking->id} rejected");

        return back()->with('success', __('messages.bookings.rejected'));
    }

    // The customer collects the car: booking -> active, car -> rented.
    public function pickup(Booking $booking)
    {
        Gate::authorize('manage', $booking);
        $this->requireStatus($booking, 'confirmed');

        if ($booking->car->status === 'maintenance') {
            return back()->with('error', __('messages.bookings.car_in_maintenance'));
        }

        DB::transaction(function () use ($booking) {
            $booking->update(['status' => 'active']);
            $booking->car->refreshStatus();
        });
        ActivityLog::record('booking.picked_up', "Booking #{$booking->id}: car #{$booking->car_id} handed over");

        return back()->with('success', __('messages.bookings.picked_up'));
    }

    // The customer returns the car: booking -> completed. Optional damage report -> maintenance record.
    public function return(Request $request, Booking $booking)
    {
        Gate::authorize('manage', $booking);
        $this->requireStatus($booking, 'active');

        $data = $request->validate([
            'damage_description' => ['nullable', 'string', 'max:1000'],
            'damage_cost' => ['nullable', 'numeric', 'min:0', 'required_with:damage_description'],
        ]);

        DB::transaction(function () use ($booking, $data) {
            $booking->update(['status' => 'completed']);

            if (! empty($data['damage_description'])) {
                Maintenance::create([
                    'car_id' => $booking->car_id,
                    'description' => "Damage reported on return of booking #{$booking->id}: {$data['damage_description']}",
                    'cost' => $data['damage_cost'],
                    'maintenance_date' => now()->toDateString(),
                    'status' => 'in_progress',
                ]);
            }

            // available, or maintenance if damage was reported
            $booking->car->refreshStatus();
        });

        ActivityLog::record('booking.returned', "Booking #{$booking->id}: car #{$booking->car_id} returned".(! empty($data['damage_description']) ? ' with damage' : ''));

        return back()->with('success', __('messages.bookings.returned'));
    }

    // Guard for the status flow: e.g. only a confirmed booking can be picked up.
    private function requireStatus(Booking $booking, string $status): void
    {
        if ($booking->status !== $status) {
            abort(back()->with('error', __('messages.bookings.invalid_transition')));
        }
    }
}
