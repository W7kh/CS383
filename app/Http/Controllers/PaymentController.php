<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Payments are recorded manually by agents/admins (no payment gateway).
 * Route group: ['auth', 'role:admin,agent'].
 * No destroy(): financial history is never deleted - a mistake is corrected by editing the
 * status (e.g. paid -> refunded).
 */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['booking.user', 'booking.car', 'recorder']);

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->input('payment_method'));
        }

        $payments = $query->latest()->paginate(10)->withQueryString();
        $totalPaid = Payment::where('payment_status', 'paid')->sum('amount');

        return view('payments.index', compact('payments', 'totalPaid'));
    }

    public function create(Request $request)
    {
        // Only bookings that can be paid for.
        $bookings = Booking::with(['user', 'car'])
            ->whereIn('status', ['confirmed', 'active', 'completed'])
            ->latest()
            ->get();
        $selected = $bookings->firstWhere('id', $request->integer('booking_id'));

        return view('payments.create', compact('bookings', 'selected'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePayment($request);
        $booking = Booking::findOrFail($data['booking_id']);

        if (! in_array($booking->status, ['confirmed', 'active', 'completed'])) {
            return back()->withInput()->with('error', __('messages.payments.booking_not_payable'));
        }

        // A new "paid" payment cannot be more than what is still owed.
        if ($data['payment_status'] === 'paid' && $data['amount'] > $booking->balance() + 0.001) {
            return back()->withInput()->withErrors(['amount' => __('messages.payments.exceeds_balance', ['balance' => number_format($booking->balance(), 2)])]);
        }

        $payment = Payment::create($data + ['recorded_by' => auth()->id()]);
        ActivityLog::record('payment.recorded', "Payment #{$payment->id}: {$payment->amount} SAR ({$payment->payment_method}, {$payment->payment_status}) for booking #{$booking->id}");

        return redirect()->route('bookings.show', $booking)->with('success', __('messages.payments.recorded'));
    }

    public function edit(Payment $payment)
    {
        $payment->load('booking.user', 'booking.car');

        return view('payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,card,bank_transfer'],
            'payment_status' => ['required', 'in:pending,paid,refunded,rejected'],
            'payment_date' => ['nullable', 'date', 'before_or_equal:today', 'required_if:payment_status,paid'],
        ]);

        $old = $payment->payment_status;
        $payment->update($data);
        ActivityLog::record('payment.updated', "Payment #{$payment->id} status {$old} -> {$payment->payment_status}");

        return redirect()->route('bookings.show', $payment->booking_id)->with('success', __('messages.flash.updated'));
    }

    // A pending transfer was found in the bank account -> paid (now counts as revenue).
    public function verify(Payment $payment)
    {
        if ($payment->payment_status !== 'pending') {
            return back()->with('error', __('messages.transfer.not_pending'));
        }

        // Another payment may have settled the booking in the meantime.
        if ($payment->amount > $payment->booking->balance() + 0.001) {
            return back()->with('error', __('messages.payments.exceeds_balance', ['balance' => number_format($payment->booking->balance(), 2)]));
        }

        $payment->update(['payment_status' => 'paid']);
        ActivityLog::record('payment.verified', "Transfer #{$payment->id} ({$payment->amount} SAR, ref {$payment->reference}) verified");

        return back()->with('success', __('messages.transfer.verified'));
    }

    // The transfer could not be found in the bank account.
    public function reject(Payment $payment)
    {
        if ($payment->payment_status !== 'pending') {
            return back()->with('error', __('messages.transfer.not_pending'));
        }

        $payment->update(['payment_status' => 'rejected']);
        ActivityLog::record('payment.rejected', "Transfer #{$payment->id} (ref {$payment->reference}) rejected");

        return back()->with('success', __('messages.transfer.rejected'));
    }

    private function validatePayment(Request $request): array
    {
        return $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer'],
            'payment_status' => ['required', 'in:pending,paid,refunded'],
            'payment_date' => ['nullable', 'date', 'before_or_equal:today', 'required_if:payment_status,paid'],
        ]);
    }
}
