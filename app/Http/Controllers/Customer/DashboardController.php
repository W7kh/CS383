<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        // Always query through the relationship -> a customer only ever sees their own bookings.
        $bookings = auth()->user()->bookings();

        $stats = [
            'total' => (clone $bookings)->count(),
            'active' => (clone $bookings)->where('status', 'active')->count(),
            'completed' => (clone $bookings)->where('status', 'completed')->count(),
            'pending' => (clone $bookings)->where('status', 'pending')->count(),
        ];

        $history = auth()->user()->bookings()->with('car')->latest()->paginate(10);

        return view('dashboard.customer', compact('stats', 'history'));
    }
}
