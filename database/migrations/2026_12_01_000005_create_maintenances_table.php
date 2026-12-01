<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            // A maintenance record is meaningless without its car -> cascade.
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->text('description');
            $table->decimal('cost', 10, 2)->default(0);
            $table->date('maintenance_date');
            $table->enum('status', ['in_progress', 'completed'])->default('in_progress');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
