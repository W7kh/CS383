<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id', 'brand', 'model', 'manufacturing_year', 'registration_number',
        'daily_price', 'description', 'image', 'transmission_type', 'fuel_type', 'seats', 'status',
    ];

    protected function casts(): array
    {
        return ['daily_price' => 'decimal:2'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    /**
     * Local scope: cars with NO active booking overlapping [$pickup, $return).
     * Two periods overlap when  existing.pickup_date < new.return_date AND existing.return_date > new.pickup_date.
     * Cancelled / rejected bookings do not block the car.
     * Usage: Car::availableBetween('2026-12-10', '2026-12-13')->get();
     */
    public function scopeAvailableBetween($query, string $pickup, string $return)
    {
        // The overlap rule itself lives in Booking::scopeOverlapping() (one place for the rule).
        return $query->whereDoesntHave('bookings', fn ($q) => $q->overlapping($pickup, $return));
    }

    /**
     * Recalculates the car status from its records:
     *   maintenance in progress -> 'maintenance', active rental -> 'rented', otherwise 'available'.
     * Called after pickup, return, and maintenance changes.
     */
    public function refreshStatus(): void
    {
        if ($this->maintenances()->where('status', 'in_progress')->exists()) {
            $status = 'maintenance';
        } elseif ($this->bookings()->where('status', 'active')->exists()) {
            $status = 'rented';
        } else {
            $status = 'available';
        }

        $this->update(['status' => $status]);
    }

    // Public URL of the car photo, or the template-style placeholder.
    public function imageUrl(): string
    {
        return $this->image ? asset('storage/'.$this->image) : asset('images/car-placeholder.svg');
    }
}
