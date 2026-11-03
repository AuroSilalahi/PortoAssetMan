<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds missing indexes to support common query patterns:
 *
 * - m_aset.wilayah_id + status  — dashboard and asset list filters
 * - t_penyewaan.status          — sync and rental-list status filter
 * - t_penyewaan.asset_id        — FK already constrained; add index for joins
 * - t_penyewaan.tenant_id       — FK already constrained; add index for joins
 * - t_pembayaran.status         — sync and payment-list status filter
 * - t_pembayaran.due_date       — overdue-sync date comparison
 * - t_pembayaran.rental_id      — FK already constrained; add index for joins
 * - users.wilayah_id            — staff scoping on every guarded query
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_aset', function (Blueprint $table) {
            $table->index(['wilayah_id', 'status'], 'idx_aset_wilayah_status');
        });

        Schema::table('t_penyewaan', function (Blueprint $table) {
            $table->index('status', 'idx_penyewaan_status');
            $table->index('asset_id', 'idx_penyewaan_asset_id');
            $table->index('tenant_id', 'idx_penyewaan_tenant_id');
            $table->index('end_date', 'idx_penyewaan_end_date');
        });

        Schema::table('t_pembayaran', function (Blueprint $table) {
            $table->index('status', 'idx_pembayaran_status');
            $table->index('due_date', 'idx_pembayaran_due_date');
            $table->index('rental_id', 'idx_pembayaran_rental_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('wilayah_id', 'idx_users_wilayah_id');
        });
    }

    public function down(): void
    {
        Schema::table('m_aset', function (Blueprint $table) {
            $table->dropIndex('idx_aset_wilayah_status');
        });

        Schema::table('t_penyewaan', function (Blueprint $table) {
            $table->dropIndex('idx_penyewaan_status');
            $table->dropIndex('idx_penyewaan_asset_id');
            $table->dropIndex('idx_penyewaan_tenant_id');
            $table->dropIndex('idx_penyewaan_end_date');
        });

        Schema::table('t_pembayaran', function (Blueprint $table) {
            $table->dropIndex('idx_pembayaran_status');
            $table->dropIndex('idx_pembayaran_due_date');
            $table->dropIndex('idx_pembayaran_rental_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_wilayah_id');
        });
    }
};
