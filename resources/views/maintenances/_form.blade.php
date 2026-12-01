{{-- Shared by create and edit. $maintenance is null when creating. --}}
<div class="row g-3">
    <div class="col-md-8">
        <label for="car_id" class="form-label">{{ __('messages.bookings.car') }}</label>
        <select id="car_id" name="car_id" class="form-select @error('car_id') is-invalid @enderror" required>
            <option value="">{{ __('messages.actions.choose') }}</option>
            @foreach ($cars as $car)
                <option value="{{ $car->id }}" @selected(old('car_id', $maintenance?->car_id ?? $selectedCar ?? null) == $car->id)>
                    {{ $car->brand }} {{ $car->model }} ({{ $car->registration_number }}) - {{ __('messages.car_status.'.$car->status) }}
                </option>
            @endforeach
        </select>
        @error('car_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="maintenance_date" class="form-label">{{ __('messages.maintenance.date') }}</label>
        <input type="date" id="maintenance_date" name="maintenance_date" required
               value="{{ old('maintenance_date', $maintenance?->maintenance_date?->format('Y-m-d') ?? now()->toDateString()) }}"
               class="form-control @error('maintenance_date') is-invalid @enderror">
        @error('maintenance_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label for="description" class="form-label">{{ __('messages.maintenance.description') }}</label>
        <textarea id="description" name="description" rows="3" maxlength="2000" required class="form-control @error('description') is-invalid @enderror">{{ old('description', $maintenance?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="cost" class="form-label">{{ __('messages.maintenance.cost') }}</label>
        <input type="number" id="cost" name="cost" min="0" step="0.01" required value="{{ old('cost', $maintenance?->cost ?? 0) }}" class="form-control @error('cost') is-invalid @enderror">
        @error('cost') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="status" class="form-label">{{ __('messages.maintenance.status') }}</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach (['in_progress', 'completed'] as $option)
                <option value="{{ $option }}" @selected(old('status', $maintenance?->status ?? 'in_progress') === $option)>{{ __('messages.maintenance_status.'.$option) }}</option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
<p class="small mt-3 mb-0">{{ __('messages.maintenance.status_help') }}</p>
