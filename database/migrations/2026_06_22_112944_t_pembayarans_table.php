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
        Schema::create('t_rental_payment', function (Blueprint $table) {

            $table->id();

            $table->foreignId('rental_id')
                ->constrained('t_penyewaan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->string('invoice_number')->unique();

            $table->date('due_date');

            $table->date('payment_date')->nullable();

            $table->decimal('amount', 18, 2);

            $table->decimal('penalty', 18, 2)->default(0);

            $table->decimal('total', 18, 2);

            $table->enum('payment_method', [
                'Cash',
                'Transfer',
                'QRIS',
                'Virtual Account'
            ]);

            $table->enum('status', [
                'Paid',
                'Unpaid',
                'Partial'
            ]);

            $table->string('payment_proof')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayarans');
    }
};
