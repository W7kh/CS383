<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Car;
use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Maintenance records - admins and agents. Route group: ['auth', 'role:admin,agent'].
 * The car status follows the records: 'maintenance' while a record is in_progress,
 * back to 'available' when completed (Car::refreshStatus()).
 */
class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $query = Maintenance::with('car');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $maintenances = $query->latest('maintenance_date')->latest('id')->paginate(10)->withQueryString();

        return view('maintenances.index', compact('maintenances'));
    }

    public function create(Request $request)
    {
        $cars = Car::orderBy('brand')->orderBy('model')->get();
        $selectedCar = $request->integer('car_id');

        return view('maintenances.create', compact('cars', 'selectedCar'));
    }

    public function store(Request $request)
    {
        $data = $this->validateMaintenance($request);
        $car = Car::findOrFail($data['car_id']);

        // A car out on rent cannot go into the workshop; report damage when it is returned.
        if ($data['status'] === 'in_progress' && $car->status === 'rented') {
            return back()->withInput()->with('error', __('messages.maintenance.car_rented'));
        }

        $maintenance = DB::transaction(function () use ($data, $car) {
            $maintenance = Maintenance::create($data);
            $car->refreshStatus();

            return $maintenance;
        });

        ActivityLog::record('maintenance.created', "Maintenance #{$maintenance->id} for car #{$car->id} ({$maintenance->status})");

        return redirect()->route('maintenances.index')->with('success', __('messages.flash.created'));
    }

    public function edit(Maintenance $maintenance)
    {
        $cars = Car::orderBy('brand')->orderBy('model')->get();

        return view('maintenances.edit', compact('maintenance', 'cars'));
    }

    public function update(Request $request, Maintenance $maintenance)
    {
        $data = $this->validateMaintenance($request);
        $oldCar = $maintenance->car;

        DB::transaction(function () use ($maintenance, $data, $oldCar) {
            $maintenance->update($data);
            $maintenance->car->refreshStatus();
            if ($oldCar->id !== $maintenance->car_id) {
                $oldCar->refreshStatus();   // the record was moved to another car
            }
        });

        ActivityLog::record('maintenance.updated', "Maintenance #{$maintenance->id} updated ({$maintenance->status})");

        return redirect()->route('maintenances.index')->with('success', __('messages.flash.updated'));
    }

    // Quick action from the list: mark as completed -> car becomes available again.
    public function complete(Maintenance $maintenance)
    {
        DB::transaction(function () use ($maintenance) {
            $maintenance->update(['status' => 'completed']);
            $maintenance->car->refreshStatus();
        });

        ActivityLog::record('maintenance.completed', "Maintenance #{$maintenance->id} completed, car #{$maintenance->car_id} status: {$maintenance->car->status}");

        return back()->with('success', __('messages.maintenance.completed_msg'));
    }

    private function validateMaintenance(Request $request): array
    {
        return $request->validate([
            'car_id' => ['required', 'exists:cars,id'],
            'description' => ['required', 'string', 'max:2000'],
            'cost' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'maintenance_date' => ['required', 'date'],
            'status' => ['required', 'in:in_progress,completed'],
        ]);
    }
}
