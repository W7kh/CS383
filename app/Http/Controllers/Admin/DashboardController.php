<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_cars' => Car::count(),
            'available_cars' => Car::where('status', 'available')->count(),
            'unavailable_cars' => Car::where('status', '!=', 'available')->count(),
            'customers' => User::where('role', 'customer')->count(),
            'agents' => User::where('role', 'agent')->count(),
            'bookings' => Booking::count(),
            'pending_bookings' => Booking::where('status', 'pending')->count(),
            'revenue' => Payment::where('payment_status', 'paid')->sum('amount'),
        ];

        // Monthly revenue for the last 12 months (bar chart).
        // Grouped in PHP so the same code works on MySQL and on SQLite (tests).
        $start = now()->subMonths(11)->startOfMonth();
        $paidByMonth = Payment::where('payment_status', 'paid')
            ->where('payment_date', '>=', $start)
            ->get(['amount', 'payment_date'])
            ->groupBy(fn ($payment) => $payment->payment_date->format('Y-m'))
            ->map(fn ($payments) => $payments->sum('amount'));

        $revenueChart = ['labels' => [], 'data' => []];
        for ($month = $start->copy(); $month <= now(); $month->addMonth()) {
            $revenueChart['labels'][] = $month->translatedFormat('M Y');
            $revenueChart['data'][] = round((float) ($paidByMonth[$month->format('Y-m')] ?? 0), 2);
        }

        // Bookings per status (doughnut chart). Query Builder groupBy, no user input in the SQL.
        $statusCounts = Booking::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $statusChart = ['labels' => [], 'data' => []];
        foreach (['pending', 'confirmed', 'active', 'completed', 'cancelled', 'rejected'] as $status) {
            $statusChart['labels'][] = __('messages.booking_status.'.$status);
            $statusChart['data'][] = (int) ($statusCounts[$status] ?? 0);
        }

        $recentBookings = Booking::with(['user', 'car'])->latest()->take(5)->get();

        return view('dashboard.admin', compact('stats', 'revenueChart', 'statusChart', 'recentBookings'));
    }
}
