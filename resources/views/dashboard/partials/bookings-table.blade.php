{{-- Bookings table used on the dashboards. Usage: @include('dashboard.partials.bookings-table', ['bookings' => $list]) --}}
@if ($bookings->isEmpty())
    <p class="mb-0 small">{{ __('messages.bookings.none') }}</p>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    @if ($showCustomer ?? true)
                        <th scope="col">{{ __('messages.bookings.customer') }}</th>
                    @endif
                    <th scope="col">{{ __('messages.bookings.car') }}</th>
                    <th scope="col">{{ __('messages.fields.pickup_date') }}</th>
                    <th scope="col">{{ __('messages.fields.return_date') }}</th>
                    <th scope="col">{{ __('messages.bookings.total') }}</th>
                    <th scope="col">{{ __('messages.bookings.status') }}</th>
                    <th scope="col"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td><a href="{{ route('bookings.show', $booking) }}">#{{ $booking->id }}</a></td>
                        @if ($showCustomer ?? true)
                            <td>{{ $booking->user->name }}</td>
                        @endif
                        <td>{{ $booking->car->brand }} {{ $booking->car->model }}</td>
                        <td>{{ $booking->pickup_date->format('Y-m-d') }}</td>
                        <td>{{ $booking->return_date->format('Y-m-d') }}</td>
                        <td class="text-nowrap">{{ number_format($booking->total_price, 2) }}</td>
                        <td>@include('partials.booking-status', ['status' => $booking->status])</td>
                        <td class="text-end"><a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-outline-dark">{{ __('messages.actions.view') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
