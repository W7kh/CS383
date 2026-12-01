@extends('layouts.dashboard')

@section('title', __('messages.dashboard.agent_title'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.dashboard.agent_title')])

    <div class="row row-cols-2 row-cols-md-3 g-3 mb-4">
        @include('partials.stat-card', ['label' => __('messages.stats.managed_bookings'), 'value' => $stats['managed']])
        @include('partials.stat-card', ['label' => __('messages.stats.pending_bookings'), 'value' => $stats['pending'], 'color' => 'warning'])
        @include('partials.stat-card', ['label' => __('messages.stats.confirmed_bookings'), 'value' => $stats['confirmed'], 'color' => 'info'])
        @include('partials.stat-card', ['label' => __('messages.stats.awaiting_pickup'), 'value' => $stats['awaiting_pickup'], 'color' => 'dark'])
        @include('partials.stat-card', ['label' => __('messages.stats.awaiting_return'), 'value' => $stats['awaiting_return'], 'color' => 'danger'])
        @include('partials.stat-card', ['label' => __('messages.transfer.to_verify'), 'value' => $stats['transfers_to_verify'], 'color' => 'warning'])
    </div>

    @if ($stats['transfers_to_verify'] > 0)
        <p class="small">
            <a href="{{ route('payments.index', ['payment_status' => 'pending']) }}">{{ __('messages.transfer.open_list') }}</a>
        </p>
    @endif

    <div class="bg-white mb-4 p-3 shadow-sm">
        <h2 class="fw-bold h6 text-dark">{{ __('messages.stats.pending_requests') }}</h2>
        @include('dashboard.partials.bookings-table', ['bookings' => $pendingRequests])
    </div>

    <div class="bg-white p-3 shadow-sm">
        <h2 class="fw-bold h6 text-dark">{{ __('messages.stats.awaiting_pickup') }}</h2>
        @include('dashboard.partials.bookings-table', ['bookings' => $todaysPickups])
    </div>
@endsection
