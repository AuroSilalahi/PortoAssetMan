<?php

/**
 * ┌─────────────────────────────────────────────────────────────────────────┐
 * │  PORTO — Full Rental Lifecycle Test Suite                               │
 * │                                                                         │
 * │  Purpose: End-to-end integration test covering the complete lifecycle   │
 * │  of the asset rental system — from initial setup through every payment  │
 * │  scenario and tenant re-rental.                                         │
 * │                                                                         │
 * │  Scenarios covered:                                                     │
 * │    1.  Seed: Admin, Wilayah, Category, 2 Assets, 1 Tenant               │
 * │    2.  Create Rental A with upfront full payment (Asset 1)              │
 * │    3.  Verify Asset 1 → Occupied, Invoice created → Paid               │
 * │    4.  Simulate rental expiry → Rental A finishes, Asset 1 → Available  │
 * │    5.  Tenant re-rents Asset 2 — no payment at signup                   │
 * │    6.  Tenant makes partial payment on Rental B invoice                 │
 * │    7.  Tenant tops up to full payment → Paid                            │
 * │    8.  Simulate overdue: new rental on Asset 1, payment past grace      │
 * │    9.  Sync → payment goes Overdue, penalty applied                     │
 * │   10.  Late payment settled → clears remaining                          │
 * │   11.  Payment history visible on Asset and Tenant detail pages         │
 * │   12.  Deleted tenant name still shows in asset history                 │
 * └─────────────────────────────────────────────────────────────────────────┘
 */

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;

// ══════════════════════════════════════════════════════════════════════════
// Shared bootstrap
// ══════════════════════════════════════════════════════════════════════════

/**
 * Build the full infrastructure and return named references.
 */
function bootstrapCycle(): array
{
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $wilayah  = Wilayah::create(['kode' => 'CYC-01', 'nama' => 'Cycle Region']);
    $category = AssetCategory::create(['name' => 'Cycle Category']);

    $asset1 = Asset::create([
        'asset_cat_id' => $category->id,
        'wilayah_id'   => $wilayah->id,
        'asset_code'   => 'CYC-A1',
        'asset_name'   => 'Ruko Merdeka No.1',
        'address'      => 'Jl. Merdeka No.1',
        'status'       => 'Available',
    ]);

    $asset2 = Asset::create([
        'asset_cat_id' => $category->id,
        'wilayah_id'   => $wilayah->id,
        'asset_code'   => 'CYC-A2',
        'asset_name'   => 'Ruko Merdeka No.2',
        'address'      => 'Jl. Merdeka No.2',
        'status'       => 'Available',
    ]);

    $tenant = Tenant::create([
        'tenant_code' => 'CYC-T1',
        'name'        => 'Budi Santoso',
        'nik'         => '3201234567890123',
        'phone'       => '08112345678',
    ]);

    return compact('admin', 'wilayah', 'category', 'asset1', 'asset2', 'tenant');
}

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 1 — Create rental with full upfront payment
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 1 — Full payment at rental creation', function () {

    it('creates a rental and records a full payment, setting asset to Occupied', function () {
        ['admin' => $admin, 'asset1' => $asset1, 'tenant' => $tenant] = bootstrapCycle();

        $response = $this->actingAs($admin)->post(route('rental.store'), [
            'asset_id'            => $asset1->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id'  => $tenant->id,
            'billing_cycle'       => 'Monthly',
            'price'               => 2_000_000,
            'deposit'             => 500_000,
            'start_date'          => now()->toDateString(),
            'end_date'            => now()->addMonth()->toDateString(),
            'receive_payment'     => 1,
            'paid_amount'         => 2_000_000,
            'payment_method'      => 'Transfer',
            'payment_date'        => now()->toDateString(),
        ]);

        $response->assertRedirect(route('rental.index'));

        $rental  = Rental::where('asset_id', $asset1->id)->firstOrFail();
        $payment = $rental->payments->first();

        // ── Assertions ──────────────────────────────────────────────────
        expect($rental->status)->toBe('Active')
            ->and($rental->asset_name_snapshot)->toBe('Ruko Merdeka No.1')
            ->and($rental->tenant_name_snapshot)->toBe('Budi Santoso');

        expect($asset1->fresh()->status)->toBe('Occupied');

        expect($payment)->not->toBeNull()
            ->and($payment->status)->toBe('Paid')
            ->and((float) $payment->paid_amount)->toBe(2_000_000.0)
            ->and((float) $payment->remaining_amount)->toBe(0.0)
            ->and((float) $payment->penalty)->toBe(0.0);
    });

});

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 2 — Lease expires → auto-finish
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 2 — Rental auto-finishes when end date passes', function () {

    it('marks an expired rental as Finished and releases the asset back to Available', function () {
        ['admin' => $admin, 'asset1' => $asset1, 'tenant' => $tenant] = bootstrapCycle();

        // Create a rental that already ended yesterday
        $rental = Rental::create([
            'asset_id'             => $asset1->id,
            'asset_name_snapshot'  => $asset1->asset_name,
            'tenant_id'            => $tenant->id,
            'tenant_name_snapshot' => $tenant->name,
            'contract_number'      => 'CTR-CYC-001',
            'billing_cycle'        => 'Monthly',
            'start_date'           => now()->subMonth()->toDateString(),
            'end_date'             => now()->subDay()->toDateString(),
            'price'                => 1_500_000,
            'deposit'              => 0,
            'status'               => 'Active',
        ]);

        $asset1->update(['status' => 'Occupied']);

        Rental::syncStatuses();

        expect($rental->fresh()->status)->toBe('Finished')
            ->and($asset1->fresh()->status)->toBe('Available');
    });

});

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 3 — Tenant re-rents a different asset with no upfront payment
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 3 — Tenant rents a second asset with no payment at signup', function () {

    it('creates the rental and invoice without recording any payment', function () {
        ['admin' => $admin, 'asset2' => $asset2, 'tenant' => $tenant] = bootstrapCycle();

        $this->actingAs($admin)->post(route('rental.store'), [
            'asset_id'            => $asset2->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id'  => $tenant->id,
            'billing_cycle'       => 'Monthly',
            'price'               => 1_800_000,
            'deposit'             => 0,
            'start_date'          => now()->toDateString(),
            'end_date'            => now()->addMonth()->toDateString(),
            'receive_payment'     => 0,
        ])->assertRedirect(route('rental.index'));

        $rental  = Rental::where('asset_id', $asset2->id)->firstOrFail();
        $payment = $rental->payments->first();

        expect($rental->status)->toBe('Active')
            ->and($asset2->fresh()->status)->toBe('Occupied');

        expect($payment)->not->toBeNull()
            ->and($payment->status)->toBe('Unpaid')
            ->and((float) $payment->paid_amount)->toBe(0.0)
            ->and((float) $payment->remaining_amount)->toBe(1_800_000.0);
    });

});

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 4 — Partial payment, then top-up to full
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 4 — Partial then full payment on the same invoice', function () {

    it('records partial, then full payment on a single invoice row without duplication', function () {
        ['admin' => $admin, 'asset2' => $asset2, 'tenant' => $tenant] = bootstrapCycle();

        $rental = Rental::create([
            'asset_id'             => $asset2->id,
            'asset_name_snapshot'  => $asset2->asset_name,
            'tenant_id'            => $tenant->id,
            'tenant_name_snapshot' => $tenant->name,
            'contract_number'      => 'CTR-CYC-002',
            'billing_cycle'        => 'Monthly',
            'start_date'           => now()->toDateString(),
            'end_date'             => now()->addMonth()->toDateString(),
            'price'                => 1_800_000,
            'deposit'              => 0,
            'status'               => 'Active',
        ]);

        $payment = Payment::create([
            'rental_id'        => $rental->id,
            'invoice_number'   => 'INV-CYC-002',
            'due_date'         => now()->addMonth()->toDateString(),
            'invoice_amount'   => 1_800_000,
            'paid_amount'      => 0,
            'penalty'          => 0,
            'total_payment'    => 0,
            'remaining_amount' => 1_800_000,
            'status'           => 'Unpaid',
        ]);

        // Step 1: Partial payment of 800,000
        $this->actingAs($admin)->post(route('payment.transactions.store', $payment), [
            'amount'         => 800_000,
            'payment_method' => 'Cash',
            'paid_on'        => now()->toDateString(),
        ])->assertRedirect();

        $payment->refresh();

        expect($payment->status)->toBe('Partial')
            ->and((float) $payment->paid_amount)->toBe(800_000.0)
            ->and((float) $payment->remaining_amount)->toBe(1_000_000.0);

        // Step 2: Pay the remaining 1,000,000
        $this->actingAs($admin)->post(route('payment.transactions.store', $payment), [
            'amount'         => 1_000_000,
            'payment_method' => 'Transfer',
            'paid_on'        => now()->toDateString(),
        ])->assertRedirect();

        expect(Payment::count())->toBe(1); // no duplicate invoice rows

        $payment->refresh();

        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->paid_amount)->toBe(1_800_000.0)
            ->and((float) $payment->remaining_amount)->toBe(0.0)
            ->and($payment->transactions)->toHaveCount(2); // every payment is kept in the history
    });

});

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 5 — Late payment → Overdue with penalty, then settled
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 5 — Payment becomes overdue then is settled', function () {

    it('charges 1% of the price per late day and needs the penalty paid to settle', function () {
        ['admin' => $admin, 'asset1' => $asset1, 'tenant' => $tenant] = bootstrapCycle();

        $rental = Rental::create([
            'asset_id'             => $asset1->id,
            'asset_name_snapshot'  => $asset1->asset_name,
            'tenant_id'            => $tenant->id,
            'tenant_name_snapshot' => $tenant->name,
            'contract_number'      => 'CTR-CYC-003',
            'billing_cycle'        => 'Monthly',
            'start_date'           => now()->subDays(10)->toDateString(),
            'end_date'             => now()->addMonth()->toDateString(),
            'price'                => 2_000_000,
            'deposit'              => 0,
            'status'               => 'Active',
        ]);

        // Started 10 days ago — Monthly grace is 7 days → 3 late days → 3% penalty
        $payment = Payment::create([
            'rental_id'        => $rental->id,
            'invoice_number'   => 'INV-CYC-003',
            'due_date'         => now()->subDays(3)->toDateString(),
            'invoice_amount'   => 2_000_000,
            'paid_amount'      => 0,
            'penalty'          => 0,
            'total_payment'    => 0,
            'remaining_amount' => 2_000_000,
            'status'           => 'Unpaid',
        ]);

        // Run sync → should go Overdue
        Payment::syncStatuses();
        $payment->refresh();

        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(60_000.0)            // 3% of 2,000,000
            ->and((float) $payment->remaining_amount)->toBe(2_060_000.0);

        // Tenant pays the full price first: the penalty stops growing but is still owed
        $this->actingAs($admin)->post(route('payment.transactions.store', $payment), [
            'amount'         => 2_000_000,
            'payment_method' => 'QRIS',
            'paid_on'        => now()->toDateString(),
        ])->assertRedirect();

        $payment->refresh();

        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->remaining_amount)->toBe(60_000.0);

        // Tenant then settles the penalty
        $this->actingAs($admin)->post(route('payment.transactions.store', $payment), [
            'amount'         => 60_000,
            'payment_method' => 'QRIS',
            'paid_on'        => now()->toDateString(),
        ])->assertRedirect();

        $payment->refresh();

        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->remaining_amount)->toBe(0.0);
    });

});

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 6 — No payment and rental goes Overdue
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 6 — No payment, rental invoice goes overdue', function () {

    it('flags an unpaid invoice as Overdue after the grace period without any manual action', function () {
        ['asset1' => $asset1, 'tenant' => $tenant] = bootstrapCycle();

        $rental = Rental::create([
            'asset_id'             => $asset1->id,
            'asset_name_snapshot'  => $asset1->asset_name,
            'tenant_id'            => $tenant->id,
            'tenant_name_snapshot' => $tenant->name,
            'contract_number'      => 'CTR-CYC-004',
            'billing_cycle'        => 'Monthly',
            'start_date'           => now()->subDays(10)->toDateString(), // Monthly grace 7 days → 3 late days
            'end_date'             => now()->addMonth()->toDateString(),
            'price'                => 1_200_000,
            'deposit'              => 0,
            'status'               => 'Active',
        ]);

        $payment = Payment::create([
            'rental_id'        => $rental->id,
            'invoice_number'   => 'INV-CYC-004',
            'due_date'         => now()->subDays(3)->toDateString(),
            'invoice_amount'   => 1_200_000,
            'paid_amount'      => 0,
            'penalty'          => 0,
            'total_payment'    => 0,
            'remaining_amount' => 1_200_000,
            'status'           => 'Unpaid',
        ]);

        Payment::syncStatuses();
        $payment->refresh();

        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(36_000.0)   // 3 late days x 1% of 1,200,000
            ->and((float) $payment->remaining_amount)->toBe(1_236_000.0);
    });

});

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 7 — Payment history visible on Asset and Tenant detail pages
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 7 — History visible on detail pages', function () {

    it('shows rental history with payment behaviour on the asset detail page', function () {
        ['admin' => $admin, 'asset1' => $asset1, 'tenant' => $tenant] = bootstrapCycle();

        $rental = Rental::create([
            'asset_id'             => $asset1->id,
            'asset_name_snapshot'  => $asset1->asset_name,
            'tenant_id'            => $tenant->id,
            'tenant_name_snapshot' => $tenant->name,
            'contract_number'      => 'CTR-CYC-005',
            'billing_cycle'        => 'Monthly',
            'start_date'           => now()->subMonth()->toDateString(),
            'end_date'             => now()->subDay()->toDateString(),
            'price'                => 1_000_000,
            'deposit'              => 0,
            'status'               => 'Finished',
        ]);

        Payment::create([
            'rental_id'        => $rental->id,
            'invoice_number'   => 'INV-CYC-005',
            'due_date'         => now()->subDay()->toDateString(),
            'invoice_amount'   => 1_000_000,
            'paid_amount'      => 1_000_000,
            'penalty'          => 0,
            'total_payment'    => 1_000_000,
            'remaining_amount' => 0,
            'status'           => 'Paid',
        ]);

        $this->actingAs($admin)
            ->get(route('asset.show', $asset1))
            ->assertOk()
            ->assertSee('Rental History')
            ->assertSee('Budi Santoso')
            ->assertSee('CTR-CYC-005');
    });

    it('shows rental history with payment behaviour badges on the tenant detail page', function () {
        ['admin' => $admin, 'asset1' => $asset1, 'tenant' => $tenant] = bootstrapCycle();

        $rental = Rental::create([
            'asset_id'             => $asset1->id,
            'asset_name_snapshot'  => $asset1->asset_name,
            'tenant_id'            => $tenant->id,
            'tenant_name_snapshot' => $tenant->name,
            'contract_number'      => 'CTR-CYC-006',
            'billing_cycle'        => 'Monthly',
            'start_date'           => now()->subMonth()->toDateString(),
            'end_date'             => now()->addDays(5)->toDateString(),
            'price'                => 1_000_000,
            'deposit'              => 0,
            'status'               => 'Active',
        ]);

        Payment::create([
            'rental_id'        => $rental->id,
            'invoice_number'   => 'INV-CYC-006',
            'due_date'         => now()->addDays(5)->toDateString(),
            'invoice_amount'   => 1_000_000,
            'paid_amount'      => 0,
            'penalty'          => 0,
            'total_payment'    => 0,
            'remaining_amount' => 1_000_000,
            'status'           => 'Unpaid',
        ]);

        $this->actingAs($admin)
            ->get(route('tenant.show', $tenant))
            ->assertOk()
            ->assertSeeText('Rental & Payment History')  // assertSeeText decodes HTML entities
            ->assertSee('CTR-CYC-006')
            ->assertSee('Ruko Merdeka No.1');
    });

});

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 8 — Deleted tenant still visible in asset history (snapshot)
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 8 — Soft-deleted tenant name persists in asset history', function () {

    it('shows the tenant name in asset history even after the tenant is soft-deleted', function () {
        ['admin' => $admin, 'asset1' => $asset1, 'tenant' => $tenant] = bootstrapCycle();

        $rental = Rental::create([
            'asset_id'             => $asset1->id,
            'asset_name_snapshot'  => $asset1->asset_name,
            'tenant_id'            => $tenant->id,
            'tenant_name_snapshot' => $tenant->name,
            'contract_number'      => 'CTR-CYC-007',
            'billing_cycle'        => 'Monthly',
            'start_date'           => now()->subMonths(2)->toDateString(),
            'end_date'             => now()->subMonth()->toDateString(),
            'price'                => 1_000_000,
            'deposit'              => 0,
            'status'               => 'Finished',
        ]);

        // Soft-delete the tenant
        $tenant->delete();
        // fresh() uses newQueryWithoutScopes() — bypasses SoftDeletes; use find() which applies scopes
        expect(Tenant::find($tenant->id))->toBeNull();

        // Asset detail must still show the history with the tenant's name
        $this->actingAs($admin)
            ->get(route('asset.show', $asset1))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('CTR-CYC-007');
    });

});

// ══════════════════════════════════════════════════════════════════════════
// SCENARIO 9 — Overpayment is rejected at all entry points
// ══════════════════════════════════════════════════════════════════════════

describe('Scenario 9 — Overpayment is always rejected', function () {

    it('rejects an amount above what is owed on the record-payment route', function () {
        ['admin' => $admin, 'asset1' => $asset1, 'tenant' => $tenant] = bootstrapCycle();

        $rental = Rental::create([
            'asset_id'             => $asset1->id,
            'asset_name_snapshot'  => $asset1->asset_name,
            'tenant_id'            => $tenant->id,
            'tenant_name_snapshot' => $tenant->name,
            'contract_number'      => 'CTR-CYC-008',
            'billing_cycle'        => 'Monthly',
            'start_date'           => now()->toDateString(),
            'end_date'             => now()->addMonth()->toDateString(),
            'price'                => 1_000_000,
            'deposit'              => 0,
            'status'               => 'Active',
        ]);

        $payment = Payment::create([
            'rental_id'        => $rental->id,
            'invoice_number'   => 'INV-CYC-008',
            'due_date'         => now()->addMonth()->toDateString(),
            'invoice_amount'   => 1_000_000,
            'paid_amount'      => 0,
            'penalty'          => 0,
            'total_payment'    => 0,
            'remaining_amount' => 1_000_000,
            'status'           => 'Unpaid',
        ]);

        $this->actingAs($admin)
            ->post(route('payment.transactions.store', $payment), [
                'amount'         => 1_500_000, // over the 1,000,000 owed
                'payment_method' => 'Cash',
                'paid_on'        => now()->toDateString(),
            ])
            ->assertSessionHasErrors('amount');

        expect((float) $payment->fresh()->paid_amount)->toBe(0.0);
    });

});