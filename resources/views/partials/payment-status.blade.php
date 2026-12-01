{{-- Coloured badge for a payment status. Usage: @include('partials.payment-status', ['status' => $payment->payment_status]) --}}
@php($colors = ['pending' => 'warning', 'paid' => 'success', 'refunded' => 'secondary', 'rejected' => 'danger'])
<span class="badge text-bg-{{ $colors[$status] ?? 'light' }}">{{ __('messages.payment_status.'.$status) }}</span>
