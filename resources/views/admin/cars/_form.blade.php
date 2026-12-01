{{-- Fields shared by create.blade.php and edit.blade.php. $car is null when creating. --}}
<div class="row g-3">
    <div class="col-md-6">
        <label for="brand" class="form-label">{{ __('messages.cars.brand') }}</label>
        <input type="text" id="brand" name="brand" value="{{ old('brand', $car?->brand) }}" class="form-control @error('brand') is-invalid @enderror" required maxlength="100">
        @error('brand') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="model" class="form-label">{{ __('messages.cars.model') }}</label>
        <input type="text" id="model" name="model" value="{{ old('model', $car?->model) }}" class="form-control @error('model') is-invalid @enderror" required maxlength="100">
        @error('model') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="manufacturing_year" class="form-label">{{ __('messages.cars.year') }}</label>
        <input type="number" id="manufacturing_year" name="manufacturing_year" value="{{ old('manufacturing_year', $car?->manufacturing_year) }}" min="1990" max="{{ date('Y') + 1 }}" class="form-control @error('manufacturing_year') is-invalid @enderror" required>
        @error('manufacturing_year') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="registration_number" class="form-label">{{ __('messages.cars.registration_number') }}</label>
        <input type="text" id="registration_number" name="registration_number" dir="ltr" value="{{ old('registration_number', $car?->registration_number) }}" class="form-control @error('registration_number') is-invalid @enderror" required maxlength="20">
        @error('registration_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="category_id" class="form-label">{{ __('messages.cars.category') }}</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">{{ __('messages.actions.choose') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $car?->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3">
        <label for="daily_price" class="form-label">{{ __('messages.cars.daily_price') }}</label>
        <input type="number" id="daily_price" name="daily_price" step="0.01" min="1" value="{{ old('daily_price', $car?->daily_price) }}" class="form-control @error('daily_price') is-invalid @enderror" required>
        @error('daily_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label for="seats" class="form-label">{{ __('messages.cars.seats_label') }}</label>
        <input type="number" id="seats" name="seats" min="2" max="15" value="{{ old('seats', $car?->seats ?? 5) }}" class="form-control @error('seats') is-invalid @enderror" required>
        @error('seats') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label for="transmission_type" class="form-label">{{ __('messages.cars.transmission_label') }}</label>
        <select id="transmission_type" name="transmission_type" class="form-select @error('transmission_type') is-invalid @enderror" required>
            @foreach (['automatic', 'manual'] as $option)
                <option value="{{ $option }}" @selected(old('transmission_type', $car?->transmission_type) === $option)>{{ __('messages.cars.transmission.'.$option) }}</option>
            @endforeach
        </select>
        @error('transmission_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label for="fuel_type" class="form-label">{{ __('messages.cars.fuel_label') }}</label>
        <select id="fuel_type" name="fuel_type" class="form-select @error('fuel_type') is-invalid @enderror" required>
            @foreach (['petrol', 'diesel', 'hybrid', 'electric'] as $option)
                <option value="{{ $option }}" @selected(old('fuel_type', $car?->fuel_type) === $option)>{{ __('messages.cars.fuel.'.$option) }}</option>
            @endforeach
        </select>
        @error('fuel_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="status" class="form-label">{{ __('messages.cars.status') }}</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach (['available', 'rented', 'maintenance'] as $option)
                <option value="{{ $option }}" @selected(old('status', $car?->status ?? 'available') === $option)>{{ __('messages.car_status.'.$option) }}</option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-8">
        <label for="image" class="form-label">{{ __('messages.cars.photo') }} <span class="small text-muted">({{ __('messages.fields.optional') }}, JPG/PNG/WEBP, 2 MB)</span></label>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror">
        @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @if ($car?->image)
            <img src="{{ $car->imageUrl() }}" alt="" width="120" class="mt-2 car-card-img">
        @endif
    </div>

    <div class="col-12">
        <label for="description" class="form-label">{{ __('messages.cars.description') }} <span class="small text-muted">({{ __('messages.fields.optional') }})</span></label>
        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror" maxlength="2000">{{ old('description', $car?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
