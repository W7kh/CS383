<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;   // HasApiTokens: Sanctum createToken()

    // 'role' is NOT fillable on purpose: a visitor must not be able to register as admin
    // by adding role=admin to the form. Roles are set explicitly by the admin / seeders.
    protected $fillable = ['name', 'email', 'password', 'phone'];

    // telegram_* are set with forceFill() only (not mass assignable).
    protected $hidden = ['password', 'remember_token', 'telegram_link_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Bookings this user made as a customer.
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // Bookings this user created on behalf of customers (agent/admin).
    public function createdBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'created_by');
    }

    public function recordedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
