<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_pembayaran', function (Blueprint $table) {
            $table->decimal('total_payment', 18, 2)->default(0);
        });

        DB::table('t_pembayaran')->update([
            'total_payment' => DB::raw('paid_amount + penalty'),
        ]);
    }

    public function down(): void
    {
        Schema::table('t_pembayaran', function (Blueprint $table) {
            $table->dropColumn('total_payment');
        });
    }
};
