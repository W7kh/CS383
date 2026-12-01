@extends('layouts.dashboard')

@section('title', __('messages.bookings.new'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.bookings.new')])

    <form method="POST" action="{{ route('bookings.store') }}" class="bg-white p-4 shadow-sm">
        @csrf

        <div class="row g-3">
            {{-- Agents/admins choose the customer they are booking for --}}
            @if ($customers->isNotEmpty())
                <div class="col-12">
                    <label for="user_id" class="form-label">{{ __('messages.bookings.customer') }}</label>
                    <select id="user_id" name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                        <option value="">{{ __('messages.actions.choose') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('user_id') == $customer->id)>{{ $customer->name }} ({{ $customer->email }})</option>
                        @endforeach
                    </select>
                    @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endif

            <div class="col-12">
                <label for="car_id" class="form-label">{{ __('messages.bookings.car') }}</label>
                <select id="car_id" name="car_id" class="form-select @error('car_id') is-invalid @enderror" required>
                    <option value="">{{ __('messages.actions.choose') }}</option>
                    @foreach ($cars as $car)
                        <option value="{{ $car->id }}" @selected(old('car_id', $selectedCar) == $car->id)>
                            {{ $car->brand }} {{ $car->model }} {{ $car->manufacturing_year }} - {{ __('messages.cars.price_per_day', ['price' => number_format($car->daily_price, 2)]) }}
                        </option>
                    @endforeach
                </select>
                @error('car_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            @include('bookings._dates')

            <div class="col-12">
                <label for="notes" class="form-label">{{ __('messages.bookings.notes') }} <span class="small text-muted">({{ __('messages.fields.optional') }})</span></label>
                <textarea id="notes" name="notes" rows="2" maxlength="500" class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <p class="small mt-3 mb-0">{{ __('messages.bookings.price_note') }}</p>

        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.bookings.submit') }}</button>
            <a href="{{ route('bookings.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
