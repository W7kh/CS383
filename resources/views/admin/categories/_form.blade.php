{{-- Shared by create and edit. $category is null when creating. --}}
<div class="mb-3">
    <label for="name" class="form-label">{{ __('messages.categories.name') }}</label>
    <input type="text" id="name" name="name" value="{{ old('name', $category?->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="100">
    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="mb-3">
    <label for="description" class="form-label">{{ __('messages.categories.description') }} <span class="small text-muted">({{ __('messages.fields.optional') }})</span></label>
    <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror" maxlength="1000">{{ old('description', $category?->description) }}</textarea>
    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
