@extends('layouts.dashboard')

@php($isStaff = in_array(auth()->user()->role, ['admin', 'agent']))

@section('title', __('messages.nav.bookings'))

@section('page')
    @include('partials.page-header', [
        'title' => $isStaff ? __('messages.nav.bookings') : __('messages.nav.my_bookings'),
        'action' => route('bookings.create'),
        'actionLabel' => __('messages.bookings.new'),
    ])

    <form method="GET" action="{{ route('bookings.index') }}" class="bg-white p-3 mb-3 shadow-sm row g-2 align-items-end">
        @if ($isStaff)
            <div class="col-md-6">
                <label for="search" class="form-label small">{{ __('messages.actions.search') }}</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('messages.bookings.search_placeholder') }}">
            </div>
        @endif
        <div class="col-md-4">
            <label for="status" class="form-label small">{{ __('messages.bookings.status') }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('messages.actions.all') }}</option>
                @foreach (['pending', 'confirmed', 'active', 'completed', 'cancelled', 'rejected'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('messages.booking_status.'.$status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-auto ms-auto">
            <button type="submit" class="btn btn-dark px-4">{{ __('messages.actions.filter') }}</button>
        </div>
    </form>

    <div class="bg-white p-3 shadow-sm">
        @include('dashboard.partials.bookings-table', ['bookings' => $bookings, 'showCustomer' => $isStaff])
        <div class="mt-3">{{ $bookings->links() }}</div>
    </div>
@endsection
