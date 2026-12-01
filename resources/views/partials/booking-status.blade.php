{{-- Coloured badge for a booking status. Usage: @include('partials.booking-status', ['status' => $booking->status]) --}}
@php($colors = ['pending' => 'warning', 'confirmed' => 'info', 'active' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary', 'rejected' => 'danger'])
<span class="badge text-bg-{{ $colors[$status] ?? 'light' }}">{{ __('messages.booking_status.'.$status) }}</span>
