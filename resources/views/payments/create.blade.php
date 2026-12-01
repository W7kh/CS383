@extends('layouts.dashboard')

@section('title', __('messages.payments.record'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.payments.record')])

    <form method="POST" action="{{ route('payments.store') }}" class="bg-white p-4 shadow-sm">
        @csrf
        <div class="row g-3">
            <div class="col-md-8">
                <label for="booking_id" class="form-label">{{ __('messages.bookings.booking') }}</label>
                <select id="booking_id" name="booking_id" class="form-select @error('booking_id') is-invalid @enderror" required>
                    <option value="">{{ __('messages.actions.choose') }}</option>
                    @foreach ($bookings as $booking)
                        <option value="{{ $booking->id }}" @selected(old('booking_id', $selected?->id) == $booking->id)>
                            #{{ $booking->id }} - {{ $booking->user->name }} - {{ $booking->car->brand }} {{ $booking->car->model }} ({{ __('messages.payments.balance') }}: {{ number_format($booking->balance(), 2) }})
                        </option>
                    @endforeach
                </select>
                @error('booking_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label for="amount" class="form-label">{{ __('messages.payments.amount') }}</label>
                <input type="number" id="amount" name="amount" min="0.01" step="0.01" required
                       value="{{ old('amount', $selected ? number_format($selected->balance(), 2, '.', '') : '') }}"
                       class="form-control @error('amount') is-invalid @enderror">
                @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            @include('payments._fields', ['payment' => null])
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.save') }}</button>
            <a href="{{ route('payments.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
