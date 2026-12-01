<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Customer reports a bank transfer for their own booking  [Additional].
 *
 * Why not "Pay now"? Real card payments need a payment gateway (PCI-DSS); a button that marks a booking
 * as paid would let anyone skip paying. Instead the customer submits the transfer details and the payment
 * is saved as PENDING. It counts as revenue only after an agent/admin finds the money in the bank account
 * and clicks Verify (PaymentController@verify).
 */
class BankTransferController extends Controller
{
    public function store(Request $request, Booking $booking)
    {
        // Own booking, confirmed/active/completed, something still owed (BookingPolicy::pay) -> else 403.
        Gate::authorize('pay', $booking);

        // The customer cannot report more than what is still open (minus transfers already waiting).
        $remaining = round($booking->balance() - $booking->pendingAmount(), 2);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$remaining],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['required', 'string', 'max:100'],
        ]);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => $data['amount'],
            'payment_method' => 'bank_transfer',   // always a bank transfer
            'payment_status' => 'pending',         // never "paid" from the customer side
            'payment_date' => $data['payment_date'],
            'reference' => $data['reference'],
            'recorded_by' => auth()->id(),
        ]);

        ActivityLog::record('payment.transfer_submitted', "Customer submitted transfer #{$payment->id}: {$payment->amount} SAR, ref {$payment->reference}, booking #{$booking->id}");

        return back()->with('success', __('messages.transfer.submitted'));
    }
}
