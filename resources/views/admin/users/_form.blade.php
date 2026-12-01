{{-- Shared by create and edit. $user is null when creating. --}}
<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">{{ __('messages.fields.name') }}</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user?->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="255">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label">{{ __('messages.fields.email') }}</label>
        <input type="email" id="email" name="email" value="{{ old('email', $user?->email) }}" class="form-control @error('email') is-invalid @enderror" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="phone" class="form-label">{{ __('messages.fields.phone') }} <span class="small text-muted">({{ __('messages.fields.optional') }})</span></label>
        <input type="tel" id="phone" name="phone" dir="ltr" value="{{ old('phone', $user?->phone) }}" class="form-control @error('phone') is-invalid @enderror" maxlength="20">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="role" class="form-label">{{ __('messages.users.role') }}</label>
        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
            @foreach (['customer', 'agent', 'admin'] as $role)
                <option value="{{ $role }}" @selected(old('role', $user?->role ?? 'customer') === $role)>{{ __('messages.roles.'.$role) }}</option>
            @endforeach
        </select>
        @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="password" class="form-label">
            {{ __('messages.fields.password') }}
            @if ($user)
                <span class="small text-muted">({{ __('messages.users.keep_password') }})</span>
            @endif
        </label>
        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" @required(! $user) autocomplete="new-password">
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="password_confirmation" class="form-label">{{ __('messages.fields.password_confirm') }}</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" @required(! $user) autocomplete="new-password">
    </div>
</div>
