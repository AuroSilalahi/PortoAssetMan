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
        Schema::create('m_penyewa', function (Blueprint $table) {

            $table->id();

            $table->string('tenant_code', 30)->unique();

            $table->string('name');
            $table->string('nik', 20)->unique();

            $table->string('phone', 20);

            $table->string('email')->nullable();

            $table->text('address')->nullable();

            $table->string('npwp')->nullable();

            $table->string('emergency_contact')->nullable();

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
        Schema::dropIfExists('m_penyewa');
    }
};
