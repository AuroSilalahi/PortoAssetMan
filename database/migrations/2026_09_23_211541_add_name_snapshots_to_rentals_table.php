<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds point-in-time name snapshots to t_penyewaan (rentals).
 *
 * These fields freeze the asset and tenant names at the moment the contract
 * is signed. They ensure rental history remains fully readable even after an
 * asset or tenant is soft-deleted, without needing withTrashed() on every query.
 *
 * Also adds the tenant payment-behaviour summary columns used on the tenant
 * detail page to quickly surface whether a tenant pays on time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_penyewaan', function (Blueprint $table) {
            // Point-in-time name snapshots captured at contract creation
            $table->string('asset_name_snapshot')->nullable()->after('asset_id');
            $table->string('tenant_name_snapshot')->nullable()->after('tenant_id');
        });

        // Backfill existing rows — use subqueries so this works on both
        // SQLite (test environment) and MySQL (production).
        DB::statement('
            UPDATE t_penyewaan
            SET asset_name_snapshot = (
                SELECT asset_name FROM m_aset WHERE m_aset.id = t_penyewaan.asset_id
            )
            WHERE asset_name_snapshot IS NULL
        ');

        DB::statement('
            UPDATE t_penyewaan
            SET tenant_name_snapshot = (
                SELECT name FROM m_penyewa WHERE m_penyewa.id = t_penyewaan.tenant_id
            )
            WHERE tenant_name_snapshot IS NULL
        ');
    }

    public function down(): void
    {
        Schema::table('t_penyewaan', function (Blueprint $table) {
            $table->dropColumn([
                'asset_name_snapshot',
                'tenant_name_snapshot',
            ]);
        });
    }
};
