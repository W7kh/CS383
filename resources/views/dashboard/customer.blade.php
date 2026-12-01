@extends('layouts.dashboard')

@section('title', __('messages.dashboard.customer_title'))

@section('page')
    @include('partials.page-header', [
        'title' => __('messages.dashboard.customer_title'),
        'action' => route('cars.index'),
        'actionLabel' => __('messages.cars.browse'),
    ])

    <p>{{ __('messages.dashboard.welcome', ['name' => auth()->user()->name]) }}</p>

    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        @include('partials.stat-card', ['label' => __('messages.stats.total_reservations'), 'value' => $stats['total']])
        @include('partials.stat-card', ['label' => __('messages.stats.active_rentals'), 'value' => $stats['active'], 'color' => 'primary'])
        @include('partials.stat-card', ['label' => __('messages.stats.completed_rentals'), 'value' => $stats['completed'], 'color' => 'success'])
        @include('partials.stat-card', ['label' => __('messages.stats.pending_bookings'), 'value' => $stats['pending'], 'color' => 'warning'])
    </div>

    <div class="bg-white p-3 shadow-sm">
        <h2 class="fw-bold h6 text-dark">{{ __('messages.stats.booking_history') }}</h2>
        @include('dashboard.partials.bookings-table', ['bookings' => $history, 'showCustomer' => false])
        <div class="mt-3">{{ $history->links() }}</div>
    </div>
@endsection
