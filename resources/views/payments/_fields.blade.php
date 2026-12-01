{{-- Method / status / date fields shared by create and edit. $payment is null when creating. --}}
<div class="col-md-4">
    <label for="payment_method" class="form-label">{{ __('messages.payments.method') }}</label>
    <select id="payment_method" name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
        @foreach (['cash', 'card', 'bank_transfer'] as $option)
            <option value="{{ $option }}" @selected(old('payment_method', $payment?->payment_method) === $option)>{{ __('messages.payment_method.'.$option) }}</option>
        @endforeach
    </select>
    @error('payment_method') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-md-4">
    <label for="payment_status" class="form-label">{{ __('messages.payments.status') }}</label>
    <select id="payment_status" name="payment_status" class="form-select @error('payment_status') is-invalid @enderror" required>
        {{-- 'rejected' only makes sense for an existing customer transfer --}}
        @foreach ($payment ? ['paid', 'pending', 'refunded', 'rejected'] : ['paid', 'pending', 'refunded'] as $option)
            <option value="{{ $option }}" @selected(old('payment_status', $payment?->payment_status ?? 'paid') === $option)>{{ __('messages.payment_status.'.$option) }}</option>
        @endforeach
    </select>
    @error('payment_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-md-4">
    <label for="payment_date" class="form-label">{{ __('messages.payments.date') }}</label>
    <input type="date" id="payment_date" name="payment_date" max="{{ now()->toDateString() }}"
           value="{{ old('payment_date', $payment?->payment_date?->format('Y-m-d') ?? now()->toDateString()) }}"
           class="form-control @error('payment_date') is-invalid @enderror">
    @error('payment_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
