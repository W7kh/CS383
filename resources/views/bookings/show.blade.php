@extends('layouts.dashboard')

@section('title', __('messages.bookings.booking').' #'.$booking->id)

@section('page')
    @include('partials.page-header', ['title' => __('messages.bookings.booking').' #'.$booking->id])

    <div class="row g-3">
        {{-- Booking details --}}
        <div class="col-xl-7">
            <div class="bg-white p-4 shadow-sm h-100">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="fw-bold h5 text-dark mb-1">{{ $booking->car->brand }} {{ $booking->car->model }} {{ $booking->car->manufacturing_year }}</h2>
                        <div class="small" dir="ltr">{{ $booking->car->registration_number }}</div>
                    </div>
                    @include('partials.booking-status', ['status' => $booking->status])
                </div>

                <dl class="row small mb-0">
                    <dt class="col-sm-5">{{ __('messages.bookings.customer') }}</dt>
                    <dd class="col-sm-7">{{ $booking->user->name }} <span class="text-muted">({{ $booking->user->email }})</span></dd>

                    <dt class="col-sm-5">{{ __('messages.fields.pickup_date') }}</dt>
                    <dd class="col-sm-7">{{ $booking->pickup_date->format('Y-m-d') }}</dd>

                    <dt class="col-sm-5">{{ __('messages.fields.return_date') }}</dt>
                    <dd class="col-sm-7">{{ $booking->return_date->format('Y-m-d') }}</dd>

                    <dt class="col-sm-5">{{ __('messages.bookings.days') }}</dt>
                    <dd class="col-sm-7">{{ $booking->days }}</dd>

                    <dt class="col-sm-5">{{ __('messages.cars.daily_price') }}</dt>
                    <dd class="col-sm-7">{{ number_format($booking->car->daily_price, 2) }}</dd>

                    <dt class="col-sm-5">{{ __('messages.bookings.total') }}</dt>
                    <dd class="col-sm-7 fw-bold text-dark">{{ number_format($booking->total_price, 2) }}</dd>

                    @if ($booking->creator)
                        <dt class="col-sm-5">{{ __('messages.bookings.created_by') }}</dt>
                        <dd class="col-sm-7">{{ $booking->creator->name }}</dd>
                    @endif

                    @if ($booking->notes)
                        <dt class="col-sm-5">{{ __('messages.bookings.notes') }}</dt>
                        <dd class="col-sm-7">{{ $booking->notes }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Actions: shown only to users allowed to perform them (the routes check again) --}}
        <div class="col-xl-5">
            <div class="bg-white p-4 shadow-sm h-100">
                <h2 class="fw-bold h6 text-dark">{{ __('messages.actions.actions') }}</h2>

                <div class="d-flex flex-wrap gap-2">
                    @can('manage', $booking)
                        @if ($booking->status === 'pending')
                            <form method="POST" action="{{ route('bookings.confirm', $booking) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success">{{ __('messages.bookings.confirm') }}</button>
                            </form>
                            <form method="POST" action="{{ route('bookings.reject', $booking) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-danger">{{ __('messages.bookings.reject') }}</button>
                            </form>
                        @endif

                        @if ($booking->status === 'confirmed')
                            <form method="POST" action="{{ route('bookings.pickup', $booking) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-primary">{{ __('messages.bookings.mark_pickup') }}</button>
                            </form>
                        @endif
                    @endcan

                    @can('cancel', $booking)
                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm(@js(__('messages.bookings.confirm_cancel')))">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-outline-dark">{{ __('messages.bookings.cancel') }}</button>
                        </form>
                    @endcan
                </div>

                {{-- Return form with optional damage report --}}
                @can('manage', $booking)
                    @if ($booking->status === 'active')
                        <form method="POST" action="{{ route('bookings.return', $booking) }}" class="mt-2">
                            @csrf
                            @method('PATCH')
                            <p class="small mb-2">{{ __('messages.bookings.damage_help') }}</p>
                            <div class="mb-2">
                                <label for="damage_description" class="form-label small">{{ __('messages.bookings.damage_description') }} <span class="text-muted">({{ __('messages.fields.optional') }})</span></label>
                                <textarea id="damage_description" name="damage_description" rows="2" maxlength="1000" class="form-control @error('damage_description') is-invalid @enderror">{{ old('damage_description') }}</textarea>
                                @error('damage_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-2">
                                <label for="damage_cost" class="form-label small">{{ __('messages.bookings.damage_cost') }}</label>
                                <input type="number" id="damage_cost" name="damage_cost" min="0" step="0.01" value="{{ old('damage_cost') }}" class="form-control @error('damage_cost') is-invalid @enderror">
                                @error('damage_cost') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <button type="submit" class="btn btn-primary">{{ __('messages.bookings.mark_return') }}</button>
                        </form>
                    @endif
                @endcan

                @if (in_array($booking->status, ['completed', 'cancelled', 'rejected']))
                    <p class="small mb-0 mt-2">{{ __('messages.bookings.closed') }}</p>
                @elseif (auth()->user()->cannot('manage', $booking) && auth()->user()->cannot('cancel', $booking))
                    {{-- e.g. a customer looking at a confirmed booking --}}
                    <p class="small mb-0">{{ __('messages.bookings.contact_agency') }}</p>
                @endif
            </div>
        </div>

        {{-- Payments --}}
        <div class="col-12">
            <div class="bg-white p-4 shadow-sm">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h2 class="fw-bold h6 text-dark mb-0">{{ __('messages.nav.payments') }}</h2>
                    <div class="small">
                        {{ __('messages.payments.paid') }}: <strong class="text-dark">{{ number_format($booking->paidAmount(), 2) }}</strong>
                        &middot; {{ __('messages.payments.balance') }}: <strong class="text-dark">{{ number_format($booking->balance(), 2) }}</strong>
                    </div>
                </div>

                @if ($booking->payments->isEmpty())
                    <p class="small mb-0">{{ __('messages.payments.none') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">{{ __('messages.payments.amount') }}</th>
                                    <th scope="col">{{ __('messages.payments.method') }}</th>
                                    <th scope="col">{{ __('messages.payments.status') }}</th>
                                    <th scope="col">{{ __('messages.payments.date') }}</th>
                                    <th scope="col">{{ __('messages.transfer.reference') }}</th>
                                    @can('manage-bookings')
                                        <th scope="col"></th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($booking->payments as $payment)
                                    <tr>
                                        <td>{{ $payment->id }}</td>
                                        <td>{{ number_format($payment->amount, 2) }}</td>
                                        <td>{{ __('messages.payment_method.'.$payment->payment_method) }}</td>
                                        <td>@include('partials.payment-status', ['status' => $payment->payment_status])</td>
                                        <td>{{ $payment->payment_date?->format('Y-m-d') ?? '-' }}</td>
                                        <td dir="ltr">{{ $payment->reference ?? '-' }}</td>
                                        @can('manage-bookings')
                                            <td class="text-end text-nowrap">
                                                {{-- Pending customer transfer: staff check the bank account, then verify or reject --}}
                                                @if ($payment->payment_status === 'pending')
                                                    <form method="POST" action="{{ route('payments.verify', $payment) }}" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-sm btn-success">{{ __('messages.transfer.verify') }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('payments.reject', $payment) }}" class="d-inline"
                                                          onsubmit="return confirm(@js(__('messages.transfer.confirm_reject')))">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.transfer.reject') }}</button>
                                                    </form>
                                                @endif
                                                <a href="{{ route('payments.edit', $payment) }}" class="btn btn-sm btn-outline-primary">{{ __('messages.actions.edit') }}</a>
                                            </td>
                                        @endcan
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- Customer: report a bank transfer (saved as pending until staff verify it) --}}
                @can('pay', $booking)
                    <div class="border-top mt-3 pt-3">
                        <h3 class="fw-bold h6 text-dark">{{ __('messages.transfer.title') }}</h3>
                        <p class="small mb-2">{{ __('messages.transfer.help') }}</p>
                        <p class="small bg-light border p-2 mb-3" dir="ltr">{{ __('messages.transfer.bank_details') }}</p>

                        <form method="POST" action="{{ route('bookings.transfer', $booking) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-sm-3">
                                <label for="amount" class="form-label small">{{ __('messages.payments.amount') }}</label>
                                <input type="number" id="amount" name="amount" min="1" step="0.01" required
                                       max="{{ number_format($booking->balance() - $booking->pendingAmount(), 2, '.', '') }}"
                                       value="{{ old('amount', number_format($booking->balance() - $booking->pendingAmount(), 2, '.', '')) }}"
                                       class="form-control @error('amount') is-invalid @enderror">
                                @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-3">
                                <label for="payment_date" class="form-label small">{{ __('messages.transfer.date') }}</label>
                                <input type="date" id="payment_date" name="payment_date" required max="{{ now()->toDateString() }}"
                                       value="{{ old('payment_date', now()->toDateString()) }}"
                                       class="form-control @error('payment_date') is-invalid @enderror">
                                @error('payment_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-4">
                                <label for="reference" class="form-label small">{{ __('messages.transfer.reference') }}</label>
                                <input type="text" id="reference" name="reference" required maxlength="100" dir="ltr"
                                       value="{{ old('reference') }}" class="form-control @error('reference') is-invalid @enderror">
                                @error('reference') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-2">
                                <button type="submit" class="btn btn-primary w-100">{{ __('messages.transfer.submit') }}</button>
                            </div>
                        </form>
                    </div>
                @endcan

                @if (auth()->user()->role === 'customer' && $booking->pendingAmount() > 0)
                    <p class="small mt-3 mb-0">{{ __('messages.transfer.waiting', ['amount' => number_format($booking->pendingAmount(), 2)]) }}</p>
                @endif

                @can('manage-bookings')
                    {{-- Hidden while pending transfers already cover the balance (verify those first) --}}
                    @if ($booking->isPayable() && $booking->balance() - $booking->pendingAmount() > 0)
                        <a href="{{ route('payments.create', ['booking_id' => $booking->id]) }}" class="btn btn-primary btn-sm mt-3">{{ __('messages.payments.record') }}</a>
                    @endif
                @endcan
            </div>
        </div>
    </div>
@endsection
