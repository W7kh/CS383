@extends('layouts.dashboard')

@section('title', __('messages.payments.edit'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.payments.edit').' #'.$payment->id])

    <form method="POST" action="{{ route('payments.update', $payment) }}" class="bg-white p-4 shadow-sm">
        @csrf
        @method('PUT')

        <p class="small">
            {{ __('messages.bookings.booking') }} #{{ $payment->booking_id }} -
            {{ $payment->booking->user->name }} - {{ $payment->booking->car->brand }} {{ $payment->booking->car->model }}<br>
            {{ __('messages.payments.amount') }}: <strong class="text-dark">{{ number_format($payment->amount, 2) }}</strong>
            <span class="text-muted">({{ __('messages.payments.amount_locked') }})</span>
        </p>

        <div class="row g-3">
            @include('payments._fields', ['payment' => $payment])
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.update') }}</button>
            <a href="{{ route('bookings.show', $payment->booking_id) }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
