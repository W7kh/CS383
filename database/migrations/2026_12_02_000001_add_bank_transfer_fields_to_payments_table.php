<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer bank-transfer submissions [Additional]:
 *  - reference: the bank transfer reference number entered by the customer
 *  - payment_status gets 'rejected' (staff could not find the transfer)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('reference', 100)->nullable()->after('payment_date');
            $table->enum('payment_status', ['pending', 'paid', 'refunded', 'rejected'])->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('reference');
            $table->enum('payment_status', ['pending', 'paid', 'refunded'])->default('pending')->change();
        });
    }
};
