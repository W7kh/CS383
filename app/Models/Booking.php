<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    // days and total_price are calculated on the server (Phase 4), never taken from the form.
    protected $fillable = [
        'user_id', 'car_id', 'created_by', 'pickup_date', 'return_date',
        'days', 'total_price', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'return_date' => 'date',
            'total_price' => 'decimal:2',
        ];
    }

    /**
     * Local scope: bookings that still block the car AND overlap the period [$pickup, $return).
     * Two periods overlap when  existing.pickup_date < new.return_date AND existing.return_date > new.pickup_date.
     * A booking returned on the 10th does not block a new booking picked up on the 10th.
     */
    public function scopeOverlapping($query, string $pickup, string $return)
    {
        return $query->whereNotIn('status', ['cancelled', 'rejected'])
            ->where('pickup_date', '<', $return)
            ->where('return_date', '>', $pickup);
    }

    // Total of payments with status "paid" (refunded/pending payments are not counted).
    public function paidAmount(): float
    {
        return (float) $this->payments()->where('payment_status', 'paid')->sum('amount');
    }

    public function balance(): float
    {
        return max(0, (float) $this->total_price - $this->paidAmount());
    }

    // Transfers submitted by the customer that staff have not verified yet.
    public function pendingAmount(): float
    {
        return (float) $this->payments()->where('payment_status', 'pending')->sum('amount');
    }

    // Statuses for which a payment can be recorded or submitted.
    public function isPayable(): bool
    {
        return in_array($this->status, ['confirmed', 'active', 'completed']);
    }

    // Mutators: always store pickup/return as plain 'Y-m-d' (no time part), so the overlap
    // comparison works the same on MySQL (DATE column) and SQLite (text column used in tests).
    protected function pickupDate(): Attribute
    {
        return Attribute::make(set: fn ($value) => Carbon::parse($value)->toDateString());
    }

    protected function returnDate(): Attribute
    {
        return Attribute::make(set: fn ($value) => Carbon::parse($value)->toDateString());
    }

    // withTrashed(): booking history still shows the customer / car after they are soft-deleted.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
