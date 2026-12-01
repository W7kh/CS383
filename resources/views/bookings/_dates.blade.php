{{-- Pickup / return date fields, used on the booking form and on the car details page --}}
<div class="col-sm-6">
    <label for="pickup_date" class="form-label">{{ __('messages.fields.pickup_date') }}</label>
    <input type="date" id="pickup_date" name="pickup_date" value="{{ old('pickup_date', request('pickup_date')) }}" min="{{ now()->toDateString() }}"
           class="form-control @error('pickup_date') is-invalid @enderror" required>
    @error('pickup_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-sm-6">
    <label for="return_date" class="form-label">{{ __('messages.fields.return_date') }}</label>
    <input type="date" id="return_date" name="return_date" value="{{ old('return_date', request('return_date')) }}" min="{{ now()->addDay()->toDateString() }}"
           class="form-control @error('return_date') is-invalid @enderror" required>
    @error('return_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
