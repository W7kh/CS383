@extends('layouts.app')

@section('title', __('messages.nav.fleet'))

@section('content')
    <section class="bg-secondary py-5">
        <div class="container">
            <h1 class="display-6 fw-bold text-white mb-2">{{ __('messages.fleet.title') }}</h1>
            <p class="text-white-50 mb-0">{{ __('messages.fleet.subtitle') }}</p>
        </div>
    </section>

    <section class="bg-light py-5">
        <div class="container">
            <div class="row g-4">
                {{-- Filters (GET form: the URL can be bookmarked or shared) --}}
                <aside class="col-lg-3">
                    <form method="GET" action="{{ route('cars.index') }}" class="bg-white p-4 shadow-sm">
                        <h2 class="fw-bold h5 text-dark">{{ __('messages.actions.filter') }}</h2>
                        <div class="bg-primary title-bar mb-3"></div>

                        <div class="mb-3">
                            <label for="search" class="form-label small">{{ __('messages.actions.search') }}</label>
                            <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control @error('search') is-invalid @enderror" placeholder="{{ __('messages.cars.search_public') }}">
                        </div>
                        <div class="mb-3">
                            <label for="pickup_date" class="form-label small">{{ __('messages.fields.pickup_date') }}</label>
                            <input type="date" id="pickup_date" name="pickup_date" value="{{ request('pickup_date') }}" min="{{ now()->toDateString() }}" class="form-control @error('pickup_date') is-invalid @enderror">
                            @error('pickup_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="return_date" class="form-label small">{{ __('messages.fields.return_date') }}</label>
                            <input type="date" id="return_date" name="return_date" value="{{ request('return_date') }}" min="{{ now()->addDay()->toDateString() }}" class="form-control @error('return_date') is-invalid @enderror">
                            @error('return_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="category" class="form-label small">{{ __('messages.cars.category') }}</label>
                            <select id="category" name="category" class="form-select">
                                <option value="">{{ __('messages.actions.all') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="transmission" class="form-label small">{{ __('messages.cars.transmission_label') }}</label>
                            <select id="transmission" name="transmission" class="form-select">
                                <option value="">{{ __('messages.actions.all') }}</option>
                                @foreach (['automatic', 'manual'] as $option)
                                    <option value="{{ $option }}" @selected(request('transmission') === $option)>{{ __('messages.cars.transmission.'.$option) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="fuel" class="form-label small">{{ __('messages.cars.fuel_label') }}</label>
                            <select id="fuel" name="fuel" class="form-select">
                                <option value="">{{ __('messages.actions.all') }}</option>
                                @foreach (['petrol', 'diesel', 'hybrid', 'electric'] as $option)
                                    <option value="{{ $option }}" @selected(request('fuel') === $option)>{{ __('messages.cars.fuel.'.$option) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="max_price" class="form-label small">{{ __('messages.cars.max_price') }}</label>
                            <input type="number" id="max_price" name="max_price" min="0" step="10" value="{{ request('max_price') }}" class="form-control @error('max_price') is-invalid @enderror">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">{{ __('messages.hero.search') }}</button>
                        <a href="{{ route('cars.index') }}" class="btn btn-link w-100 mt-1 small">{{ __('messages.actions.reset') }}</a>
                    </form>
                </aside>

                {{-- Results --}}
                <div class="col-lg-9">
                    @if (request()->filled('pickup_date') && ! $errors->any())
                        <p class="alert alert-light border small">
                            {{ __('messages.fleet.available_between', ['from' => request('pickup_date'), 'to' => request('return_date')]) }}
                        </p>
                    @endif

                    @if ($cars->isEmpty())
                        <p class="alert alert-light border">{{ __('messages.fleet.no_results') }}</p>
                    @else
                        <div class="g-4 row row-cols-1 row-cols-md-2 row-cols-xl-3 mb-4">
                            @foreach ($cars as $car)
                                @include('partials.car-card', ['car' => $car])
                            @endforeach
                        </div>
                        {{ $cars->links() }}
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
