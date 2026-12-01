{{-- "Top Cars" card from the PrimeDrive template. Fake ratings replaced by real car specs. --}}
<div>
    <div class="bg-white border shadow-sm h-100">
        <a href="{{ route('cars.show', $car) }}">
            <img src="{{ $car->imageUrl() }}" class="img-fluid w-100 car-card-img" alt="{{ $car->brand }} {{ $car->model }}" width="600" height="450">
        </a>
        <div class="p-4">
            <h4 class="fw-bold h5">
                <a href="{{ route('cars.show', $car) }}" class="link-secondary text-decoration-none">{{ $car->brand }} {{ $car->model }} {{ $car->manufacturing_year }}</a>
            </h4>
            <p class="small mb-0">{{ $car->category->name }}</p>
            <hr>
            <div class="align-items-center d-flex justify-content-between gap-2">
                <div class="d-flex flex-wrap gap-1 small">
                    <span class="badge text-bg-light border">{{ __('messages.cars.seats', ['count' => $car->seats]) }}</span>
                    <span class="badge text-bg-light border">{{ __('messages.cars.transmission.'.$car->transmission_type) }}</span>
                    <span class="badge text-bg-light border">{{ __('messages.cars.fuel.'.$car->fuel_type) }}</span>
                </div>
                <span class="fw-bold text-dark text-nowrap">{{ __('messages.cars.price_per_day', ['price' => number_format($car->daily_price, 2)]) }}</span>
            </div>
        </div>
    </div>
</div>
