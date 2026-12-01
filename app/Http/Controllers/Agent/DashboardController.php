<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        $stats = [
            // bookings this agent created on behalf of customers
            'managed' => Booking::where('created_by', auth()->id())->count(),
            'pending' => Booking::where('status', 'pending')->count(),
            'confirmed' => Booking::where('status', 'confirmed')->count(),
            // confirmed bookings whose pickup day has come
            'awaiting_pickup' => Booking::where('status', 'confirmed')->where('pickup_date', '<=', $today)->count(),
            // active rentals whose return day has come
            'awaiting_return' => Booking::where('status', 'active')->where('return_date', '<=', $today)->count(),
            // bank transfers reported by customers, waiting to be checked against the bank account
            'transfers_to_verify' => Payment::where('payment_status', 'pending')->count(),
        ];

        $pendingRequests = Booking::with(['user', 'car'])
            ->where('status', 'pending')
            ->orderBy('pickup_date')
            ->take(5)
            ->get();

        $todaysPickups = Booking::with(['user', 'car'])
            ->where('status', 'confirmed')
            ->where('pickup_date', '<=', $today)
            ->orderBy('pickup_date')
            ->take(5)
            ->get();

        return view('dashboard.agent', compact('stats', 'pendingRequests', 'todaysPickups'));
    }
}
