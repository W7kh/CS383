<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: financial/booking history must never be silently erased.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();          // the customer
            $table->foreignId('car_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // agent/admin who created it
            $table->date('pickup_date');
            $table->date('return_date');
            $table->unsignedInteger('days');
            $table->decimal('total_price', 10, 2);
            $table->enum('status', ['pending', 'confirmed', 'active', 'completed', 'cancelled', 'rejected'])
                ->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Speeds up the overlapping-booking check (Phase 4).
            $table->index(['car_id', 'pickup_date', 'return_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
