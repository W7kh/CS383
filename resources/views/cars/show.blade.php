@extends('layouts.app')

@section('title', $car->brand.' '.$car->model)

@section('content')
    <section class="py-5">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('messages.nav.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('cars.index') }}">{{ __('messages.nav.fleet') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $car->brand }} {{ $car->model }}</li>
                </ol>
            </nav>

            <div class="row g-5 align-items-start">
                <div class="col-lg-7">
                    <img src="{{ $car->imageUrl() }}" class="img-fluid w-100 car-card-img shadow-sm" alt="{{ $car->brand }} {{ $car->model }}">
                </div>
                <div class="col-lg-5">
                    <h2 class="h5 text-primary">{{ $car->category->name }}</h2>
                    <h1 class="fw-bold display-6 text-dark">{{ $car->brand }} {{ $car->model }}</h1>
                    <div class="bg-primary title-bar mb-3"></div>

                    <p class="fs-3 fw-bold text-dark mb-1">{{ __('messages.cars.price_per_day', ['price' => number_format($car->daily_price, 2)]) }}</p>
                    <p class="mb-4">@include('partials.car-status', ['status' => $car->status])</p>

                    <dl class="row small">
                        <dt class="col-6">{{ __('messages.cars.year') }}</dt>
                        <dd class="col-6">{{ $car->manufacturing_year }}</dd>
                        <dt class="col-6">{{ __('messages.cars.seats_label') }}</dt>
                        <dd class="col-6">{{ $car->seats }}</dd>
                        <dt class="col-6">{{ __('messages.cars.transmission_label') }}</dt>
                        <dd class="col-6">{{ __('messages.cars.transmission.'.$car->transmission_type) }}</dd>
                        <dt class="col-6">{{ __('messages.cars.fuel_label') }}</dt>
                        <dd class="col-6">{{ __('messages.cars.fuel.'.$car->fuel_type) }}</dd>
                    </dl>

                    @if ($car->description)
                        <p>{{ $car->description }}</p>
                    @endif

                    @guest
                        <a href="{{ route('login') }}" class="btn btn-primary px-4 py-2">{{ __('messages.cars.login_to_book') }}</a>
                    @endguest

                    @auth
                        @if ($car->status === 'maintenance')
                            <p class="alert alert-light border small">{{ __('messages.bookings.car_in_maintenance') }}</p>
                        @elseif (auth()->user()->role === 'customer')
                            {{-- Customers book directly from the car page --}}
                            <form method="POST" action="{{ route('bookings.store') }}" class="bg-light border p-3">
                                @csrf
                                <input type="hidden" name="car_id" value="{{ $car->id }}">
                                <h2 class="fw-bold h6 text-dark">{{ __('messages.bookings.book_this_car') }}</h2>
                                {{-- Date errors show under the fields; only the car-level error needs a box --}}
                                @error('car_id')
                                    <div class="alert alert-danger small py-2">{{ $message }}</div>
                                @enderror
                                <div class="row g-2">
                                    @include('bookings._dates')
                                </div>
                                <p class="small my-2">{{ __('messages.bookings.price_note') }}</p>
                                <button type="submit" class="btn btn-primary px-4">{{ __('messages.bookings.submit') }}</button>
                            </form>
                        @else
                            {{-- Agents/admins book on behalf of a customer --}}
                            <a href="{{ route('bookings.create', ['car_id' => $car->id]) }}" class="btn btn-primary px-4 py-2">{{ __('messages.bookings.book_for_customer') }}</a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="bg-light py-5">
            <div class="container">
                <h2 class="fw-bold h3 text-dark">{{ __('messages.cars.related') }}</h2>
                <div class="bg-primary title-bar mb-4"></div>
                <div class="g-4 row row-cols-1 row-cols-md-3">
                    @foreach ($related as $relatedCar)
                        @include('partials.car-card', ['car' => $relatedCar])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
