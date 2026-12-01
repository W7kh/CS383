<?php

namespace App\Http\Controllers;

/**
 * /dashboard: sends each user to the dashboard of their role.
 * (Login/Register redirect here.)
 */
class DashboardController extends Controller
{
    public function index()
    {
        return match (auth()->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'agent' => redirect()->route('agent.dashboard'),
            default => redirect()->route('customer.dashboard'),
        };
    }
}
