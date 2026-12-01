{{-- Coloured badge for a car status. Usage: @include('partials.car-status', ['status' => $car->status]) --}}
@php($colors = ['available' => 'success', 'rented' => 'warning', 'maintenance' => 'secondary'])
<span class="badge text-bg-{{ $colors[$status] ?? 'light' }}">{{ __('messages.car_status.'.$status) }}</span>
