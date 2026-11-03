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
        Schema::create('m_aset', function (Blueprint $table) {

            $table->id();

            $table->foreignId('asset_cat_id')
                ->constrained('r_asset_catg')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('wilayah_id')
                ->constrained('r_wilayah')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('asset_code', 50)->unique();
            $table->string('asset_name', 150);

            $table->text('address');

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->enum('status', [
                'Available',
                'Occupied',
                'Maintenance',
                'Reserved'
            ])->default('Available');

            $table->date('purchase_date')->nullable();

            $table->decimal('acquisition_value', 18, 2)->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_aset');
    }
};
