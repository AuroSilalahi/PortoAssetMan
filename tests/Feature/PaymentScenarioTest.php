<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;

// ---------------------------------------------------------------------------
// Shared helpers
// ---------------------------------------------------------------------------

/**
 * Build the minimal Wilayah → AssetCategory → Asset → Tenant → Rental chain
 * needed to create a Payment, then return the Rental.
 */
function makeScenarioRental(string $suffix, string $billingCycle = 'Monthly'): Rental
{
    $wilayah = Wilayah::create(['kode' => "PS-{$suffix}", 'nama' => "Scenario Wilayah {$suffix}"]);
    $category = AssetCategory::create(['name' => "Scenario Category {$suffix}"]);

    $asset = Asset::create([
        'asset_cat_id' => $category->id,
        'wilayah_id'   => $wilayah->id,
        'asset_code'   => "PS-ASSET-{$suffix}",
        'asset_name'   => "Scenario Asset {$suffix}",
        'address'      => 'Scenario Address',
        'status'       => 'Occupied',
    ]);

    $tenant = Tenant::create([
        'tenant_code' => "PS-TENANT-{$suffix}",
        'name'        => "Scenario Tenant {$suffix}",
        'nik'         => str_pad($suffix, 16, '9'),
        'phone'       => '08100000000',
    ]);

    return Rental::create([
        'asset_id'        => $asset->id,
        'tenant_id'       => $tenant->id,
        'contract_number' => "CTR-PS-{$suffix}",
        'billing_cycle'   => $billingCycle,
        'start_date'      => now()->subMonth()->toDateString(),
        'end_date'        => now()->addMonth()->toDateString(),
        'price'           => 1000,
        'deposit'         => 0,
        'status'          => 'Active',
    ]);
}

/**
 * Create a Payment row in the given initial state.
 */
function makeScenarioPayment(Rental $rental, string $invoiceNumber, string $dueDate, string $status = 'Unpaid', float $paidAmount = 0): Payment
{
    return Payment::create([
        'rental_id'      => $rental->id,
        'invoice_number' => $invoiceNumber,
        'due_date'       => $dueDate,
        'invoice_amount' => 1000,
        'paid_amount'    => $paidAmount,
        'penalty'        => 0,
        'total_payment'  => $paidAmount,
        'remaining_amount' => max(1000 - $paidAmount, 0),
        'status'         => $status,
    ]);
}

// ---------------------------------------------------------------------------
// 1. Overdue synchronisation — Payment::syncStatuses()
// ---------------------------------------------------------------------------

describe('overdue synchronisation', function () {

    it('marks unpaid past-grace-period payments as overdue when syncStatuses runs', function () {
        $rental = makeScenarioRental('SYNC01');

        // due 8 days ago, Monthly grace = 7 days → overdue
        $payment = makeScenarioPayment($rental, 'INV-SYNC-001', now()->subDays(8)->toDateString());

        expect($payment->status)->toBe('Unpaid');

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(50.0)
            ->and((float) $payment->remaining_amount)->toBe(1050.0);
    });

    it('marks partial payments as overdue when past the grace period', function () {
        $rental = makeScenarioRental('SYNC02');

        $payment = makeScenarioPayment($rental, 'INV-SYNC-002', now()->subDays(8)->toDateString(), 'Partial', 300);

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(50.0)
            // remaining = invoice(1000) + penalty(50) - paid(300) = 750
            ->and((float) $payment->remaining_amount)->toBe(750.0);
    });

    it('leaves already-paid payments untouched during syncStatuses', function () {
        $rental = makeScenarioRental('SYNC03');

        $payment = makeScenarioPayment($rental, 'INV-SYNC-003', now()->subDays(10)->toDateString(), 'Paid', 1000);

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->penalty)->toBe(0.0);
    });

    it('does not mark a payment as overdue if it is still within the grace period', function (string $cycle, int $graceDays) {
        $rental = makeScenarioRental("SYNC04{$cycle}");
        $rental->update(['billing_cycle' => $cycle]);

        // due date is ($graceDays - 1) days ago: still 1 day left in the grace window
        $payment = makeScenarioPayment($rental, "INV-SYNC-004{$cycle}", now()->subDays($graceDays - 1)->toDateString());

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Unpaid');
    })->with([
        ['Weekly', 3],
        ['Monthly', 7],
        ['Yearly', 30],
    ]);

});

// ---------------------------------------------------------------------------
// 2. Payment made after the due date
// ---------------------------------------------------------------------------

describe('payment made after due date', function () {

    beforeEach(function () {
        $this->admin  = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->rental = makeScenarioRental('LATE01');
    });

    it('a payment submitted after the grace period locks in overdue status and penalty', function () {
        // due 8 days ago → Overdue
        $payment = makeScenarioPayment($this->rental, 'INV-LATE-001', now()->subDays(8)->toDateString());
        $payment->refreshOverdueStatus();

        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(50.0);

        // Now the tenant pays the invoice amount (not the penalty)
        $this->actingAs($this->admin)
            ->put(route('payment.update', $payment), [
                'paid_amount'    => 1000,
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'Cash',
            ])
            ->assertRedirect(route('payment.show', $payment));

        $payment->refresh();

        // Paying the invoice_amount does NOT clear overdue when penalty is still outstanding
        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->paid_amount)->toBe(1000.0)
            // penalty was already set; total_payment = paid + penalty
            ->and((float) $payment->penalty)->toBe(50.0)
            ->and((float) $payment->total_payment)->toBe(1050.0)
            ->and((float) $payment->remaining_amount)->toBe(0.0);
    });

});

// ---------------------------------------------------------------------------
// 3. Partial payment
// ---------------------------------------------------------------------------

describe('partial payment', function () {

    beforeEach(function () {
        $this->admin  = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->rental = makeScenarioRental('PART01');
    });

    it('records partial payment and sets status to Partial', function () {
        $payment = makeScenarioPayment($this->rental, 'INV-PART-001', now()->addDay()->toDateString());

        $this->actingAs($this->admin)
            ->put(route('payment.update', $payment), [
                'paid_amount'    => 400,
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'Transfer',
            ])
            ->assertRedirect(route('payment.show', $payment));

        $payment->refresh();

        expect($payment->status)->toBe('Partial')
            ->and((float) $payment->paid_amount)->toBe(400.0)
            ->and((float) $payment->penalty)->toBe(0.0)
            ->and((float) $payment->remaining_amount)->toBe(600.0)
            ->and((float) $payment->total_payment)->toBe(400.0);
    });

    it('updates cumulative paid_amount on a second partial payment without creating a duplicate row', function () {
        $payment = makeScenarioPayment($this->rental, 'INV-PART-002', now()->addDay()->toDateString());

        // First partial
        $this->actingAs($this->admin)
            ->put(route('payment.update', $payment), [
                'paid_amount'    => 400,
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'Cash',
            ]);

        // Second partial (tenant tops up to 700)
        $this->actingAs($this->admin)
            ->put(route('payment.update', $payment), [
                'paid_amount'    => 700,
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'Cash',
            ])
            ->assertRedirect(route('payment.show', $payment));

        expect(Payment::count())->toBe(1);

        $payment->refresh();
        expect($payment->status)->toBe('Partial')
            ->and((float) $payment->paid_amount)->toBe(700.0)
            ->and((float) $payment->remaining_amount)->toBe(300.0);
    });

});

// ---------------------------------------------------------------------------
// 4. Full payment
// ---------------------------------------------------------------------------

describe('full payment', function () {

    beforeEach(function () {
        $this->admin  = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->rental = makeScenarioRental('FULL01');
    });

    it('sets status to Paid when the full invoice amount is submitted before the grace period', function () {
        $payment = makeScenarioPayment($this->rental, 'INV-FULL-001', now()->addDays(5)->toDateString());

        $this->actingAs($this->admin)
            ->put(route('payment.update', $payment), [
                'paid_amount'    => 1000,
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'QRIS',
            ])
            ->assertRedirect(route('payment.show', $payment));

        $payment->refresh();

        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->paid_amount)->toBe(1000.0)
            ->and((float) $payment->penalty)->toBe(0.0)
            ->and((float) $payment->remaining_amount)->toBe(0.0)
            ->and((float) $payment->total_payment)->toBe(1000.0);
    });

    it('creates a separate invoice per rental contract and does not overwrite prior records', function () {
        $admin  = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah  = Wilayah::create(['kode' => 'PS-SEP', 'nama' => 'Separate Region']);
        $category = AssetCategory::create(['name' => 'Separate Category']);

        $asset = Asset::create([
            'asset_cat_id' => $category->id,
            'wilayah_id'   => $wilayah->id,
            'asset_code'   => 'PS-SEP-ASSET',
            'asset_name'   => 'Separate Asset',
            'address'      => 'Separate Address',
            'status'       => 'Available',
        ]);

        $tenant = Tenant::create([
            'tenant_code' => 'PS-SEP-TENANT',
            'name'        => 'Separate Tenant',
            'nik'         => '5555555555555555',
            'phone'       => '08155555555',
        ]);

        $firstEnd  = now()->subDay()->toDateString();
        $secondEnd = now()->addMonth()->toDateString();

        // First rental
        $this->actingAs($admin)->post(route('rental.store'), [
            'asset_id'          => $asset->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id'  => $tenant->id,
            'billing_cycle'     => 'Monthly',
            'price'             => 500,
            'deposit'           => 0,
            'start_date'        => now()->subMonth()->toDateString(),
            'end_date'          => $firstEnd,
            'receive_payment'   => 0,
        ])->assertRedirect(route('rental.index'));

        // Second rental (renewal)
        $this->actingAs($admin)->post(route('rental.store'), [
            'asset_id'          => $asset->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id'  => $tenant->id,
            'billing_cycle'     => 'Monthly',
            'price'             => 600,
            'deposit'           => 0,
            'start_date'        => now()->toDateString(),
            'end_date'          => $secondEnd,
            'receive_payment'   => 0,
        ])->assertRedirect(route('rental.index'));

        $payments = Payment::orderBy('id')->get();

        expect($payments)->toHaveCount(2)
            ->and($payments[0]->invoice_number)->not->toBe($payments[1]->invoice_number)
            ->and((float) $payments[0]->invoice_amount)->toBe(500.0)
            ->and((float) $payments[1]->invoice_amount)->toBe(600.0);
    });

});

// ---------------------------------------------------------------------------
// 5. Overpayment
// ---------------------------------------------------------------------------

describe('overpayment', function () {

    beforeEach(function () {
        $this->admin  = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->rental = makeScenarioRental('OVER01');
    });

    it('rejects a paid_amount that exceeds the invoice amount via the update route', function () {
        $payment = makeScenarioPayment($this->rental, 'INV-OVER-001', now()->addDay()->toDateString());

        $this->actingAs($this->admin)
            ->put(route('payment.update', $payment), [
                'paid_amount'    => 1500, // exceeds invoice_amount of 1000
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'Cash',
            ])
            ->assertSessionHasErrors('paid_amount');

        // Payment should remain unchanged
        expect((float) $payment->fresh()->paid_amount)->toBe(0.0);
    });

    it('rejects an initial overpayment when creating a rental', function () {
        $wilayah  = Wilayah::create(['kode' => 'OVR-2', 'nama' => 'Overp Wilayah']);
        $category = AssetCategory::create(['name' => 'Overp Category']);

        $asset = Asset::create([
            'asset_cat_id' => $category->id,
            'wilayah_id'   => $wilayah->id,
            'asset_code'   => 'OVR-ASSET-002',
            'asset_name'   => 'Overp Asset',
            'address'      => 'Overp Address',
            'status'       => 'Available',
        ]);

        $tenant = Tenant::create([
            'tenant_code' => 'OVR-TENANT-002',
            'name'        => 'Overp Tenant',
            'nik'         => '7777777777777777',
            'phone'       => '08177777777',
        ]);

        $this->actingAs($this->admin)
            ->post(route('rental.store'), [
                'asset_id'            => $asset->id,
                'use_existing_tenant' => 1,
                'existing_tenant_id'  => $tenant->id,
                'billing_cycle'       => 'Monthly',
                'price'               => 1000,
                'deposit'             => 0,
                'start_date'          => now()->toDateString(),
                'end_date'            => now()->addMonth()->toDateString(),
                'receive_payment'     => 1,
                'paid_amount'         => 2000, // overpayment
                'payment_date'        => now()->toDateString(),
                'payment_method'      => 'Cash',
            ])
            ->assertSessionHasErrors('paid_amount');

        expect(Payment::count())->toBe(0);
    });

});
