<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            // A category cannot be deleted while cars still use it.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('brand');
            $table->string('model');
            $table->unsignedSmallInteger('manufacturing_year');
            $table->string('registration_number')->unique();
            $table->decimal('daily_price', 10, 2);
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->enum('transmission_type', ['automatic', 'manual']);
            $table->enum('fuel_type', ['petrol', 'diesel', 'hybrid', 'electric']);
            $table->unsignedTinyInteger('seats');
            $table->enum('status', ['available', 'rented', 'maintenance'])->default('available');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
