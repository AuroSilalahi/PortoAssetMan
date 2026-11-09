<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Support\Carbon;

beforeEach(function () {
    // Fixed "today" so every date below is deterministic.
    $this->travelTo(Carbon::parse('2026-11-04 10:00:00'));
});

// ---------------------------------------------------------------------------
// Shared helpers (names unchanged so other test files keep working)
// ---------------------------------------------------------------------------

/**
 * Build the minimal Wilayah → AssetCategory → Asset → Tenant → Rental chain
 * needed to create a Payment, then return the Rental.
 * $startDate is the billing date; it defaults to one month ago.
 */
function makeScenarioRental(string $suffix, string $billingCycle = 'Monthly', ?string $startDate = null): Rental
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
        'start_date'      => $startDate ?? now()->subMonth()->toDateString(),
        'end_date'        => now()->addMonth()->toDateString(),
        'price'           => 1000,
        'deposit'         => 0,
        'status'          => 'Active',
    ]);
}

/**
 * Create a Payment row in the given initial state.
 * $dueDate is only a stored display value; the penalty is driven by the rental start date.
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
        'total_payment'  => 1000,
        'remaining_amount' => max(1000 - $paidAmount, 0),
        'status'         => $status,
    ]);
}

function payScenario(Payment $payment, int $amount, ?string $paidOn = null, string $method = 'Cash')
{
    return test()->actingAs(test()->admin)
        ->post(route('payment.transactions.store', $payment), [
            'paid_on'        => $paidOn ?? now()->toDateString(),
            'amount'         => $amount,
            'payment_method' => $method,
        ]);
}

// ---------------------------------------------------------------------------
// 1. Overdue synchronisation: Payment::syncStatuses()
// ---------------------------------------------------------------------------

describe('overdue synchronisation', function () {

    it('marks an unpaid invoice overdue and adds 1% of the price per late day', function () {
        // Monthly grace = 7 days. Started 9 days ago → grace ended 2 days ago → 2 late days.
        $rental = makeScenarioRental('SYNC01', 'Monthly', now()->subDays(9)->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-SYNC-001', now()->toDateString());

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(20.0)
            ->and((float) $payment->total_payment)->toBe(1020.0)
            ->and((float) $payment->remaining_amount)->toBe(1020.0);
    });

    it('applies the penalty to the full price when part of it was paid', function () {
        $rental = makeScenarioRental('SYNC02', 'Monthly', now()->subDays(9)->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-SYNC-002', now()->toDateString(), 'Partial', 300);

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(20.0)
            // remaining = price(1000) + penalty(20) - paid(300)
            ->and((float) $payment->remaining_amount)->toBe(720.0);
    });

    it('leaves already-paid invoices untouched', function () {
        $rental = makeScenarioRental('SYNC03', 'Monthly', now()->subDays(30)->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-SYNC-003', now()->toDateString(), 'Paid', 1000);

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->penalty)->toBe(0.0);
    });

    it('does not penalise anyone up to the last grace day', function (string $cycle, int $graceDays) {
        $rental = makeScenarioRental("SYNC04{$cycle}", $cycle, now()->subDays($graceDays)->toDateString());
        $payment = makeScenarioPayment($rental, "INV-SYNC-04{$cycle}", now()->toDateString());

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Unpaid')
            ->and((float) $payment->penalty)->toBe(0.0);
    })->with([
        ['Weekly', 3],
        ['Monthly', 7],
        ['Yearly', 30],
    ]);

    it('starts the penalty the day after the grace period', function (string $cycle, int $graceDays) {
        $rental = makeScenarioRental("SYNC05{$cycle}", $cycle, now()->subDays($graceDays + 1)->toDateString());
        $payment = makeScenarioPayment($rental, "INV-SYNC-05{$cycle}", now()->toDateString());

        Payment::syncStatuses();

        $payment->refresh();
        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(10.0);
    })->with([
        ['Weekly', 3],
        ['Monthly', 7],
        ['Yearly', 30],
    ]);

    it('caps the penalty at 35% of the price', function () {
        $rental = makeScenarioRental('SYNC06', 'Monthly', now()->subDays(200)->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-SYNC-006', now()->toDateString());

        Payment::syncStatuses();

        $payment->refresh();
        expect((float) $payment->penalty)->toBe(350.0)
            ->and((float) $payment->remaining_amount)->toBe(1350.0);
    });

});

// ---------------------------------------------------------------------------
// 2. Payment made after the grace period
// ---------------------------------------------------------------------------

describe('payment made after the grace period', function () {

    beforeEach(function () {
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    });

    it('freezes the penalty on the day the price is covered, then needs the penalty paid', function () {
        // Monthly: started 10 days ago → grace ended 3 days ago → 3 late days → penalty 30.
        $rental = makeScenarioRental('LATE01', 'Monthly', now()->subDays(10)->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-LATE-001', now()->toDateString());

        payScenario($payment, 1000)
            ->assertRedirect(route('payment.show', $payment))
            ->assertSessionHasNoErrors();

        $payment->refresh();

        // The whole price is paid, but the 30 penalty is still owed.
        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->paid_amount)->toBe(1000.0)
            ->and((float) $payment->penalty)->toBe(30.0)
            ->and((float) $payment->total_payment)->toBe(1030.0)
            ->and((float) $payment->remaining_amount)->toBe(30.0)
            ->and($payment->principal_settled_on->toDateString())->toBe('2026-11-04');

        // Five days later the penalty has NOT grown.
        $this->travelTo(now()->addDays(5));
        Payment::syncStatuses();

        expect((float) $payment->fresh()->penalty)->toBe(30.0);

        // The tenant settles the penalty.
        payScenario($payment, 30)->assertSessionHasNoErrors();

        $payment->refresh();
        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->paid_amount)->toBe(1030.0)
            ->and((float) $payment->remaining_amount)->toBe(0.0)
            ->and($payment->transactions)->toHaveCount(2);
    });

    it('does not penalise a payment that was made on time but entered late', function () {
        // Started 20 days ago, so today the invoice is 13 days late.
        // The tenant actually paid on day 3 and the admin only enters it today.
        $rental = makeScenarioRental('LATE02', 'Monthly', now()->subDays(20)->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-LATE-002', now()->toDateString());

        payScenario($payment, 1000, now()->subDays(17)->toDateString())->assertSessionHasNoErrors();

        $payment->refresh();
        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->penalty)->toBe(0.0)
            ->and((float) $payment->remaining_amount)->toBe(0.0);
    });

    it('keeps charging the penalty while only part of the price is paid', function () {
        $rental = makeScenarioRental('LATE03', 'Monthly', now()->subDays(10)->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-LATE-003', now()->toDateString());

        // The tenant pays 300 of 1000 today (3 days late).
        payScenario($payment, 300)->assertSessionHasNoErrors();

        $payment->refresh();
        expect($payment->status)->toBe('Overdue')
            ->and((float) $payment->penalty)->toBe(30.0)
            ->and((float) $payment->remaining_amount)->toBe(730.0);

        // Two more days pass without paying: penalty grows to 5%.
        $this->travelTo(now()->addDays(2));
        Payment::syncStatuses();

        $payment->refresh();
        expect((float) $payment->penalty)->toBe(50.0)
            ->and((float) $payment->remaining_amount)->toBe(750.0);
    });

});

// ---------------------------------------------------------------------------
// 3. Partial payment
// ---------------------------------------------------------------------------

describe('partial payment', function () {

    beforeEach(function () {
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->rental = makeScenarioRental('PART01', 'Monthly', now()->toDateString());
    });

    it('records a partial payment and sets status to Partial', function () {
        $payment = makeScenarioPayment($this->rental, 'INV-PART-001', now()->toDateString());

        payScenario($payment, 400, method: 'Transfer')
            ->assertRedirect(route('payment.show', $payment));

        $payment->refresh();

        expect($payment->status)->toBe('Partial')
            ->and((float) $payment->paid_amount)->toBe(400.0)
            ->and((float) $payment->penalty)->toBe(0.0)
            ->and((float) $payment->remaining_amount)->toBe(600.0)
            ->and((float) $payment->total_payment)->toBe(1000.0);
    });

    it('adds a second payment to the same invoice without creating a duplicate row', function () {
        $payment = makeScenarioPayment($this->rental, 'INV-PART-002', now()->toDateString());

        payScenario($payment, 400);
        payScenario($payment, 300)->assertRedirect(route('payment.show', $payment));

        expect(Payment::count())->toBe(1);

        $payment->refresh();
        expect($payment->status)->toBe('Partial')
            ->and((float) $payment->paid_amount)->toBe(700.0)
            ->and((float) $payment->remaining_amount)->toBe(300.0)
            ->and($payment->transactions)->toHaveCount(2);
    });

});

// ---------------------------------------------------------------------------
// 4. Full payment and separate invoices
// ---------------------------------------------------------------------------

describe('full payment', function () {

    beforeEach(function () {
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->rental = makeScenarioRental('FULL01', 'Monthly', now()->toDateString());
    });

    it('sets status to Paid when the full price is paid inside the grace period', function () {
        $payment = makeScenarioPayment($this->rental, 'INV-FULL-001', now()->toDateString());

        payScenario($payment, 1000, method: 'QRIS')
            ->assertRedirect(route('payment.show', $payment));

        $payment->refresh();

        expect($payment->status)->toBe('Paid')
            ->and((float) $payment->paid_amount)->toBe(1000.0)
            ->and((float) $payment->penalty)->toBe(0.0)
            ->and((float) $payment->remaining_amount)->toBe(0.0)
            ->and((float) $payment->total_payment)->toBe(1000.0);
    });

    it('creates a separate invoice per rental contract and does not overwrite prior records', function () {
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

        $firstStart = now()->subMonth()->toDateString();

        // First rental, paid in full on its start date.
        $this->actingAs($this->admin)->post(route('rental.store'), [
            'asset_id'            => $asset->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id'  => $tenant->id,
            'billing_cycle'       => 'Monthly',
            'price'               => 500,
            'deposit'             => 0,
            'start_date'          => $firstStart,
            'end_date'            => now()->subDay()->toDateString(),
            'receive_payment'     => 1,
            'paid_amount'         => 500,
            'payment_date'        => $firstStart,
            'payment_method'      => 'Cash',
        ])->assertRedirect(route('rental.index'));

        // Second rental (renewal)
        $this->actingAs($this->admin)->post(route('rental.store'), [
            'asset_id'            => $asset->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id'  => $tenant->id,
            'billing_cycle'       => 'Monthly',
            'price'               => 600,
            'deposit'             => 0,
            'start_date'          => now()->toDateString(),
            'end_date'            => now()->addMonth()->toDateString(),
            'receive_payment'     => 0,
        ])->assertRedirect(route('rental.index'));

        $payments = Payment::orderBy('id')->get();

        expect($payments)->toHaveCount(2)
            ->and($payments[0]->invoice_number)->not->toBe($payments[1]->invoice_number)
            ->and((float) $payments[0]->invoice_amount)->toBe(500.0)
            ->and($payments[0]->status)->toBe('Paid')
            ->and((float) $payments[0]->penalty)->toBe(0.0)
            ->and((float) $payments[1]->invoice_amount)->toBe(600.0)
            ->and($payments[1]->status)->toBe('Unpaid');
    });

    it('sets the invoice due date to the last penalty-free day', function () {
        $wilayah  = Wilayah::create(['kode' => 'PS-DUE', 'nama' => 'Due Region']);
        $category = AssetCategory::create(['name' => 'Due Category']);

        $asset = Asset::create([
            'asset_cat_id' => $category->id,
            'wilayah_id'   => $wilayah->id,
            'asset_code'   => 'PS-DUE-ASSET',
            'asset_name'   => 'Due Asset',
            'address'      => 'Due Address',
            'status'       => 'Available',
        ]);

        $tenant = Tenant::create([
            'tenant_code' => 'PS-DUE-TENANT',
            'name'        => 'Due Tenant',
            'nik'         => '6666666666666666',
            'phone'       => '08166666666',
        ]);

        $this->actingAs($this->admin)->post(route('rental.store'), [
            'asset_id'            => $asset->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id'  => $tenant->id,
            'billing_cycle'       => 'Weekly',
            'price'               => 100,
            'deposit'             => 0,
            'start_date'          => '2026-11-04',
            'end_date'            => '2026-12-04',
            'receive_payment'     => 0,
        ])->assertRedirect(route('rental.index'));

        // Weekly grace is 3 days after the start date.
        expect(Payment::first()->due_date->toDateString())->toBe('2026-11-07');
    });

});

// ---------------------------------------------------------------------------
// 5. Overpayment
// ---------------------------------------------------------------------------

describe('overpayment', function () {

    beforeEach(function () {
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    });

    it('rejects an amount above what is owed', function () {
        $rental = makeScenarioRental('OVER01', 'Monthly', now()->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-OVER-001', now()->toDateString());

        payScenario($payment, 1500)->assertSessionHasErrors('amount');

        expect((float) $payment->fresh()->paid_amount)->toBe(0.0)
            ->and($payment->transactions)->toHaveCount(0);
    });

    it('allows paying up to price plus penalty but not a rupiah more', function () {
        // 3 late days → 30 penalty → 1030 owed.
        $rental = makeScenarioRental('OVER02', 'Monthly', now()->subDays(10)->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-OVER-002', now()->toDateString());

        payScenario($payment, 1031)->assertSessionHasErrors('amount');
        payScenario($payment, 1030)->assertSessionHasNoErrors();

        expect($payment->fresh()->status)->toBe('Paid');
    });

    it('rejects any further payment once the invoice is paid in full', function () {
        $rental = makeScenarioRental('OVER03', 'Monthly', now()->toDateString());
        $payment = makeScenarioPayment($rental, 'INV-OVER-003', now()->toDateString());

        payScenario($payment, 1000)->assertSessionHasNoErrors();
        payScenario($payment, 1)->assertSessionHasErrors('amount');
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

        // Everything was rolled back: no invoice, no rental.
        expect(Payment::count())->toBe(0)
            ->and(Rental::count())->toBe(0);
    });

});

// ---------------------------------------------------------------------------
// 6. Renewal: unpaid balances are connected to the next contract
// ---------------------------------------------------------------------------

describe('renewal with an unpaid balance', function () {

    beforeEach(function () {
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // Started 20 days ago, never paid: grace ended 13 days ago → 13% penalty.
        $this->rental = makeScenarioRental('ARR01', 'Monthly', now()->subDays(20)->toDateString());
        $this->payment = makeScenarioPayment($this->rental, 'INV-ARR-001', now()->toDateString());

        $this->newAsset = Asset::create([
            'asset_cat_id' => $this->rental->asset->asset_cat_id,
            'wilayah_id'   => $this->rental->asset->wilayah_id,
            'asset_code'   => 'PS-ARR-NEW',
            'asset_name'   => 'Renewal Asset',
            'address'      => 'Renewal Address',
            'status'       => 'Available',
        ]);

        $this->renewal = fn () => $this->actingAs($this->admin)->post(route('rental.store'), [
            'asset_id'            => $this->newAsset->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id'  => $this->rental->tenant_id,
            'billing_cycle'       => 'Monthly',
            'price'               => 1000,
            'deposit'             => 0,
            'start_date'          => now()->toDateString(),
            'end_date'            => now()->addMonth()->toDateString(),
            'receive_payment'     => 0,
        ]);
    });

    it('blocks a new contract while the tenant still owes money, including the penalty', function () {
        ($this->renewal)()->assertSessionHasErrors('existing_tenant_id');

        expect(Rental::count())->toBe(1)
            ->and(Payment::count())->toBe(1);
    });

    it('allows the new contract once the old invoice is settled in full', function () {
        // 1000 price + 13% penalty = 1130
        payScenario($this->payment, 1130)->assertSessionHasNoErrors();

        ($this->renewal)()->assertRedirect(route('rental.index'));

        expect(Rental::count())->toBe(2)
            ->and(Payment::count())->toBe(2)
            ->and($this->payment->fresh()->status)->toBe('Paid');
    });

    it('does not count a cancelled contract as a debt', function () {
        $this->rental->update(['status' => 'Cancelled']);

        ($this->renewal)()->assertRedirect(route('rental.index'));

        expect(Rental::count())->toBe(2);
    });

});