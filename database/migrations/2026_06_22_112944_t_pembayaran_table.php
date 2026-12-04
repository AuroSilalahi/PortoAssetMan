<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('t_pembayaran', function (Blueprint $table) {

            $table->id();

            $table->foreignId('rental_id')
                ->constrained('t_penyewaan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Invoice
            |--------------------------------------------------------------------------
            */

            $table->string('invoice_number')->unique();

            $table->date('due_date');

            /*
            |--------------------------------------------------------------------------
            | Payment
            |--------------------------------------------------------------------------
            */

            $table->date('payment_date')->nullable();

            $table->decimal('invoice_amount', 18, 2);

            $table->decimal('paid_amount', 18, 2)->default(0);

            $table->decimal('penalty', 18, 2)->default(0);

            $table->decimal('remaining_amount', 18, 2);

            /*
            |--------------------------------------------------------------------------
            | Payment Detail
            |--------------------------------------------------------------------------
            */

            $table->enum('payment_method', [
                'Cash',
                'Transfer',
                'QRIS',
                'Virtual Account',
            ])->nullable();

            $table->string('payment_proof')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Status
            |--------------------------------------------------------------------------
            */

            $table->enum('status', [
                'Paid',
                'Partial',
                'Unpaid',
                'Overdue',
                'Cancelled',
            ])->default('Unpaid');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_pembayaran');
    }
};