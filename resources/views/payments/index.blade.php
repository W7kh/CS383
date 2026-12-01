@extends('layouts.dashboard')

@section('title', __('messages.nav.payments'))

@section('page')
    @include('partials.page-header', [
        'title' => __('messages.nav.payments'),
        'action' => route('payments.create'),
        'actionLabel' => __('messages.payments.record'),
    ])

    <form method="GET" action="{{ route('payments.index') }}" class="bg-white p-3 mb-3 shadow-sm row g-2 align-items-end">
        <div class="col-md-4">
            <label for="payment_status" class="form-label small">{{ __('messages.payments.status') }}</label>
            <select id="payment_status" name="payment_status" class="form-select">
                <option value="">{{ __('messages.actions.all') }}</option>
                @foreach (['pending', 'paid', 'refunded', 'rejected'] as $option)
                    <option value="{{ $option }}" @selected(request('payment_status') === $option)>{{ __('messages.payment_status.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="payment_method" class="form-label small">{{ __('messages.payments.method') }}</label>
            <select id="payment_method" name="payment_method" class="form-select">
                <option value="">{{ __('messages.actions.all') }}</option>
                @foreach (['cash', 'card', 'bank_transfer'] as $option)
                    <option value="{{ $option }}" @selected(request('payment_method') === $option)>{{ __('messages.payment_method.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-auto ms-auto">
            <button type="submit" class="btn btn-dark px-4">{{ __('messages.actions.filter') }}</button>
        </div>
    </form>

    <div class="bg-white p-3 shadow-sm">
        <p class="small">{{ __('messages.payments.total_paid') }}: <strong class="text-dark">{{ number_format($totalPaid, 2) }}</strong></p>

        @if ($payments->isEmpty())
            <p class="mb-0">{{ __('messages.payments.none') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">{{ __('messages.bookings.booking') }}</th>
                            <th scope="col">{{ __('messages.bookings.customer') }}</th>
                            <th scope="col">{{ __('messages.payments.amount') }}</th>
                            <th scope="col">{{ __('messages.payments.method') }}</th>
                            <th scope="col">{{ __('messages.payments.status') }}</th>
                            <th scope="col">{{ __('messages.payments.date') }}</th>
                            <th scope="col">{{ __('messages.transfer.reference') }}</th>
                            <th scope="col">{{ __('messages.payments.recorded_by') }}</th>
                            <th scope="col"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>{{ $payment->id }}</td>
                                <td><a href="{{ route('bookings.show', $payment->booking_id) }}">#{{ $payment->booking_id }}</a> {{ $payment->booking->car->brand }} {{ $payment->booking->car->model }}</td>
                                <td>{{ $payment->booking->user->name }}</td>
                                <td class="text-nowrap">{{ number_format($payment->amount, 2) }}</td>
                                <td>{{ __('messages.payment_method.'.$payment->payment_method) }}</td>
                                <td>@include('partials.payment-status', ['status' => $payment->payment_status])</td>
                                <td>{{ $payment->payment_date?->format('Y-m-d') ?? '-' }}</td>
                                <td dir="ltr">{{ $payment->reference ?? '-' }}</td>
                                <td>{{ $payment->recorder?->name ?? '-' }}</td>
                                <td class="text-end"><a href="{{ route('payments.edit', $payment) }}" class="btn btn-sm btn-outline-primary">{{ __('messages.actions.edit') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $payments->links() }}
        @endif
    </div>
@endsection
