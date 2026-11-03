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
        Schema::create('t_penyewaan', function (Blueprint $table) {

            $table->id();

            $table->foreignId('asset_id')
                ->constrained('m_aset')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('tenant_id')
                ->constrained('m_penyewa')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('contract_number')->unique();

            $table->enum('billing_cycle', [
                'Weekly',
                'Monthly',
                'Yearly'
            ]);

            $table->date('start_date');

            $table->date('end_date');

            $table->decimal('price', 18, 2);

            $table->decimal('deposit', 18, 2)->default(0);

            $table->enum('status', [
                'Pending',
                'Active',
                'Finished',
                'Cancelled'
            ])->default('Pending');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_penyewaan');
    }
};
