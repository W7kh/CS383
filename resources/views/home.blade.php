@extends('layouts.app')

@section('title', __('messages.nav.home'))

@section('content')
    {{-- Hero + search (template "poster" section) --}}
    <section class="bg-secondary pb-5 position-relative pt-5 text-white-50">
        <div class="container pb-5 pt-5">
            <div class="row">
                <div class="col-md-10 col-xl-7 pt-5">
                    <p class="fw-bold h4 text-white">{{ __('messages.hero.kicker') }}</p>
                    <h1 class="display-4 fw-bold mb-4 text-white">
                        {{ __('messages.hero.title_start') }}
                        <span class="text-primary">{{ __('messages.hero.title_commute') }}</span>
                        {{ __('messages.hero.title_or') }}
                        <span class="text-primary">{{ __('messages.hero.title_leisure') }}</span>
                    </h1>
                    <div class="bg-white p-4">
                        <h2 class="fw-bold h5 mb-3 text-dark">{{ __('messages.hero.search_title') }}</h2>
                        {{-- GET search form -> public car listing, filtered by availability for these dates --}}
                        <form method="GET" action="{{ route('cars.index') }}">
                            <div class="align-items-end gx-2 gy-3 row">
                                <div class="col-sm">
                                    <label for="pickup_date" class="form-label small text-dark">{{ __('messages.fields.pickup_date') }}</label>
                                    <input type="date" id="pickup_date" name="pickup_date" class="form-control rounded-0"
                                           min="{{ now()->toDateString() }}" value="{{ request('pickup_date') }}">
                                </div>
                                <div class="col-sm">
                                    <label for="return_date" class="form-label small text-dark">{{ __('messages.fields.return_date') }}</label>
                                    <input type="date" id="return_date" name="return_date" class="form-control rounded-0"
                                           min="{{ now()->addDay()->toDateString() }}" value="{{ request('return_date') }}">
                                </div>
                                <div class="col-sm-auto">
                                    <button type="submit" class="btn btn-primary px-4 py-2">{{ __('messages.hero.search') }}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- About + trust section --}}
    <section class="pb-5 pt-5">
        <div class="container pb-5 pt-5">
            <div class="align-items-center gx-0 gy-5 mb-5 row">
                <div class="col-lg-7">
                    <img src="{{ asset('images/about-car.jpg') }}" class="img-fluid w-100" alt="{{ __('messages.about.image_alt') }}" width="1000" height="650">
                </div>
                <div class="col-lg-5">
                    <div class="bg-white ms-lg-n5 pb-lg-5 position-relative ps-lg-5 pe-lg-3 pt-lg-5">
                        <h2 class="h5 text-primary">{{ __('messages.about.kicker') }}</h2>
                        <h3 class="fw-bold h1 mb-3 text-dark">{{ __('messages.about.title') }}</h3>
                        <div class="bg-primary title-bar mb-3"></div>
                        <p class="mb-4">{{ __('messages.about.text') }}</p>
                        @guest
                            <a href="{{ route('register') }}" class="btn btn-primary px-4 py-2">{{ __('messages.nav.signup') }}</a>
                        @endguest
                    </div>
                </div>
            </div>

            <div class="align-items-center gy-4 row">
                <div class="col-lg-4 col-xl-3 me-auto">
                    <h4 class="fw-bold h3 text-dark">{{ __('messages.trust.title') }}</h4>
                    <p class="mb-0">{{ __('messages.trust.text') }}</p>
                </div>
                <div class="col-lg-8">
                    <div class="row row-cols-md-3">
                        <div class="pb-3 pt-3">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 65 65" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="5rem" height="5rem" class="mb-3 text-primary" aria-hidden="true">
                                <path d="M54 14.908a6.172 6.172 0 0 0-8.146-5.848l-.002.001a14.905 14.905 0 0 1-9.999-.166l-2.623-.984a3.507 3.507 0 0 0-2.46 0l-2.623.984a14.905 14.905 0 0 1-9.999.166l-.002-.001A6.172 6.172 0 0 0 10 14.908V34.14a17.257 17.257 0 0 0 8.263 14.728l11.35 6.93a3.504 3.504 0 0 0 3.573.048l12.156-6.986A17.256 17.256 0 0 0 54 33.898v-18.99z"/>
                                <circle cx="32" cy="26" r="5"/>
                                <path d="M21.169 40.5C23.64 36.554 27.574 34 32 34c4.426 0 8.36 2.554 10.831 6.5"/>
                            </svg>
                            <h4 class="fw-bold h5 mb-0 text-dark">{{ __('messages.trust.insured') }}</h4>
                        </div>
                        <div class="pb-3 pt-3">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 65 65" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="5rem" height="5rem" class="mb-3 text-primary" aria-hidden="true">
                                <rect x="10" y="12" width="44" height="42" rx="3"/>
                                <path d="M10 24h44M22 8v8M42 8v8M22 38l7 7 13-13"/>
                            </svg>
                            <h4 class="fw-bold h5 mb-0 text-dark">{{ __('messages.trust.booking') }}</h4>
                        </div>
                        <div class="pb-3 pt-3">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 65 65" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="5rem" height="5rem" class="mb-3 text-primary" aria-hidden="true">
                                <circle cx="32.635" cy="32.502" r="26"/>
                                <path d="M37.039 34.711a2.369 2.369 0 0 1 1.652 2.01l.214 2a2.177 2.177 0 0 1-2.167 2.412h-.001c-5.92 0-10.727-4.807-10.727-10.728 0-1.799.444-3.495 1.228-4.985a2.779 2.779 0 0 1 2.365-1.44c.457-.051.973-.064 1.467-.077a1.956 1.956 0 0 1 2.004 2.038l-.17 4.093a1.522 1.522 0 0 1-.934 1.34l-1.584.66a6.562 6.562 0 0 0 2.251 3.485l1.456-1.725 2.946.917z"/>
                            </svg>
                            <h4 class="fw-bold h5 mb-0 text-dark">{{ __('messages.trust.support') }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- "Our Top Cars": real available cars from the database --}}
    <section id="fleet" class="bg-light pb-5 pt-5">
        <div class="container pb-5 pt-5">
            <div class="mb-4">
                <h2 class="h5 text-primary">{{ __('messages.fleet.kicker') }}</h2>
                <h3 class="fw-bold h1 mb-3 text-dark">{{ __('messages.fleet.title') }}</h3>
                <div class="bg-primary title-bar mb-3"></div>
            </div>

            @if ($featuredCars->isEmpty())
                <p class="alert alert-light border">{{ __('messages.fleet.empty') }}</p>
            @else
                <div class="g-4 row row-cols-1 row-cols-md-2 row-cols-lg-3">
                    @foreach ($featuredCars as $car)
                        @include('partials.car-card', ['car' => $car])
                    @endforeach
                </div>
                <div class="mt-5 text-center">
                    <a href="{{ route('cars.index') }}" class="btn btn-primary px-4 py-2">{{ __('messages.fleet.view_all') }}</a>
                </div>
            @endif
        </div>
    </section>

    {{-- "Browse by Category" --}}
    <section id="categories" class="pb-5 pt-5">
        <div class="container pb-5 pt-5">
            <div class="mb-4">
                <h2 class="h5 text-primary">{{ __('messages.categories.kicker') }}</h2>
                <h3 class="fw-bold h1 mb-3 text-dark">{{ __('messages.categories.title') }}</h3>
                <div class="bg-primary title-bar mb-3"></div>
            </div>

            @if ($categories->isEmpty())
                <p class="alert alert-light border">{{ __('messages.categories.empty') }}</p>
            @else
                <div class="g-4 row row-cols-1 row-cols-sm-2 row-cols-lg-4">
                    @foreach ($categories as $category)
                        <div>
                            <a href="{{ route('cars.index', ['category' => $category->id]) }}" class="bg-dark d-block p-4 shadow-sm text-center text-decoration-none h-100">
                                <span class="text-primary">@include('partials.logo', ['size' => '4em'])</span>
                                <h4 class="fw-bold h5 mb-1 mt-2 text-white">{{ $category->name }}</h4>
                                <p class="mb-0 small text-white-50">{{ trans_choice('messages.categories.cars_count', $category->cars_count, ['count' => $category->cars_count]) }}</p>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
