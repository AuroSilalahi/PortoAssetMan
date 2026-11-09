<?php

/**
 * Replaces tests/Feature/PaymentUpdateTest.php (delete that file).
 * Covers the "Record Payment" flow, the live quote endpoint and the payment page.
 */

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A fake disk that lives in memory. Storage::fake() writes real folders under
 * storage/framework/testing, which intermittently fails on Windows (antivirus or
 * indexing keeps the just-deleted folder locked). Falls back to Storage::fake()
 * when league/flysystem-memory is not installed.
 */
if (! function_exists('fakeDisk')) {
    function fakeDisk(string $name): void
    {
        if (class_exists(\League\Flysystem\InMemory\InMemoryFilesystemAdapter::class)) {
            $adapter = new \League\Flysystem\InMemory\InMemoryFilesystemAdapter();

            Storage::set($name, new \Illuminate\Filesystem\FilesystemAdapter(
                new \League\Flysystem\Filesystem($adapter),
                $adapter
            ));

            return;
        }

        Storage::fake($name);
    }
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-04 10:00:00'));
    fakeDisk('public');

    $this->user = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->wilayah = Wilayah::create(['kode' => 'PAY-01', 'nama' => 'Payment Region']);
    $this->category = AssetCategory::create(['name' => 'Payment Category']);
    $this->asset = Asset::create([
        'asset_cat_id' => $this->category->id,
        'wilayah_id' => $this->wilayah->id,
        'asset_code' => 'PAY-ASSET-001',
        'asset_name' => 'Payment Asset',
        'address' => 'Payment Address',
        'status' => 'Available',
    ]);
    $this->tenant = Tenant::create([
        'tenant_code' => 'PAY-TENANT-001',
        'name' => 'Payment Tenant',
        'nik' => '3333333333333333',
        'phone' => '08123456789',
    ]);

    // Starts today, so the grace period is still running.
    $this->rental = Rental::create([
        'asset_id' => $this->asset->id,
        'tenant_id' => $this->tenant->id,
        'contract_number' => 'CTR-2026-09-09991',
        'billing_cycle' => 'Monthly',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
        'price' => 1000,
        'deposit' => 0,
        'status' => 'Active',
    ]);
});

function makeUpdatablePayment(Rental $rental, string $dueDate): Payment
{
    return Payment::create([
        'rental_id' => $rental->id,
        'invoice_number' => 'INV-2026-09-09991',
        'due_date' => $dueDate,
        'invoice_amount' => 1000,
        'paid_amount' => 0,
        'penalty' => 0,
        'total_payment' => 1000,
        'remaining_amount' => 1000,
        'status' => 'Unpaid',
    ]);
}

function recordTx(Payment $payment, array $overrides = [])
{
    return test()->actingAs(test()->user)->post(
        route('payment.transactions.store', $payment),
        array_merge([
            'paid_on' => now()->toDateString(),
            'amount' => 400,
            'payment_method' => 'Cash',
        ], $overrides)
    );
}

// ---------------------------------------------------------------------------
// Rental creation
// ---------------------------------------------------------------------------

test('an initial payment amount requires a payment date', function () {
    $this->actingAs($this->user)
        ->post(route('rental.store'), [
            'asset_id' => $this->asset->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id' => $this->tenant->id,
            'billing_cycle' => 'Monthly',
            'price' => 1000,
            'deposit' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'receive_payment' => 1,
            'paid_amount' => 500,
            'payment_method' => 'Cash',
        ])
        ->assertSessionHasErrors('payment_date');

    expect(Payment::count())->toBe(0);
});

test('an initial payment is stored as the first entry in the payment history', function () {
    // The default asset already has an active rental, so rent a free one.
    $freeAsset = Asset::create([
        'asset_cat_id' => $this->category->id,
        'wilayah_id' => $this->wilayah->id,
        'asset_code' => 'PAY-ASSET-002',
        'asset_name' => 'Free Payment Asset',
        'address' => 'Payment Address',
        'status' => 'Available',
    ]);

    $this->actingAs($this->user)
        ->post(route('rental.store'), [
            'asset_id' => $freeAsset->id,
            'use_existing_tenant' => 1,
            'existing_tenant_id' => $this->tenant->id,
            'billing_cycle' => 'Monthly',
            'price' => 1000,
            'deposit' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'receive_payment' => 1,
            'paid_amount' => 400,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Transfer',
        ])
        ->assertRedirect(route('rental.index'));

    $payment = Payment::first();

    expect($payment->status)->toBe('Partial')
        ->and((float) $payment->paid_amount)->toBe(400.0)
        ->and((float) $payment->remaining_amount)->toBe(600.0)
        ->and($payment->transactions)->toHaveCount(1)
        ->and($payment->transactions->first()->received_by)->toBe($this->user->id);
});

// ---------------------------------------------------------------------------
// Recording a payment
// ---------------------------------------------------------------------------

test('recording a payment adds a history row and updates the invoice', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    recordTx($payment, ['amount' => 400, 'payment_method' => 'Transfer'])
        ->assertRedirect(route('payment.show', $payment))
        ->assertSessionHas('success');

    $payment->refresh();
    $transaction = $payment->transactions->first();

    expect($payment->status)->toBe('Partial')
        ->and((float) $payment->paid_amount)->toBe(400.0)
        ->and($payment->transactions)->toHaveCount(1)
        ->and((float) $transaction->amount)->toBe(400.0)
        ->and($transaction->payment_method)->toBe('Transfer')
        ->and($transaction->received_by)->toBe($this->user->id);
});

test('each history row remembers the penalty and late days at that moment', function () {
    // Started 10 days ago → 3 late days → penalty 30.
    $this->rental->update(['start_date' => now()->subDays(10)->toDateString()]);
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    recordTx($payment, ['amount' => 300])->assertSessionHasNoErrors();

    $transaction = $payment->fresh()->transactions->first();

    expect($transaction->late_days)->toBe(3)
        ->and((float) $transaction->penalty_snapshot)->toBe(30.0);
});

test('a payment requires a date, an amount and a method', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    $this->actingAs($this->user)
        ->post(route('payment.transactions.store', $payment), [])
        ->assertSessionHasErrors(['paid_on', 'amount', 'payment_method']);

    expect($payment->transactions)->toHaveCount(0);
});

test('a payment amount must be a whole positive number', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    recordTx($payment, ['amount' => 0])->assertSessionHasErrors('amount');
    recordTx($payment, ['amount' => -5])->assertSessionHasErrors('amount');
    recordTx($payment, ['amount' => 10.5])->assertSessionHasErrors('amount');
});

test('a payment cannot be dated in the future', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    recordTx($payment, ['paid_on' => now()->addDay()->toDateString()])
        ->assertSessionHasErrors('paid_on');

    expect($payment->transactions)->toHaveCount(0);
});

test('a payment cannot be dated before the previous payment', function () {
    $this->rental->update(['start_date' => now()->subDays(5)->toDateString()]);
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    recordTx($payment, ['paid_on' => now()->subDays(1)->toDateString(), 'amount' => 100])
        ->assertSessionHasNoErrors();

    recordTx($payment, ['paid_on' => now()->subDays(3)->toDateString(), 'amount' => 100])
        ->assertSessionHasErrors('paid_on');

    expect($payment->fresh()->transactions)->toHaveCount(1);
});

test('the invoice cannot be edited by hand any more', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    $this->actingAs($this->user)
        ->put('/payment/'.$payment->id, ['paid_amount' => 1000])
        ->assertStatus(405);

    expect((float) $payment->fresh()->paid_amount)->toBe(0.0);
});

test('a payment proof is stored with its history row', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    recordTx($payment, [
        'amount' => 400,
        'payment_proof' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $path = $payment->fresh()->transactions->first()->payment_proof;

    expect($path)->not->toBeNull();
    Storage::disk('public')->assertExists($path);
});

test('a rejected payment does not leave its proof file behind', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    recordTx($payment, [
        'amount' => 5000, // more than is owed
        'payment_proof' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('amount');

    expect(Storage::disk('public')->allFiles('payment-proof'))->toBeEmpty();
});

// ---------------------------------------------------------------------------
// Quote endpoint (the popup's live calculation)
// ---------------------------------------------------------------------------

test('the quote endpoint calculates the penalty as of the chosen date', function () {
    // Started 30 days ago, Monthly → grace ended 23 days ago.
    $this->rental->update(['start_date' => now()->subDays(30)->toDateString()]);
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    $this->actingAs($this->user)
        ->getJson(route('payment.quote', ['payment' => $payment, 'date' => now()->subDays(20)->toDateString()]))
        ->assertOk()
        ->assertJson([
            'late_days' => 3,
            'penalty' => 30,
            'total_due' => 1030,
            'remaining' => 1030,
        ]);

    $this->actingAs($this->user)
        ->getJson(route('payment.quote', ['payment' => $payment, 'date' => now()->toDateString()]))
        ->assertOk()
        ->assertJson(['late_days' => 23, 'penalty' => 230, 'remaining' => 1230]);
});

test('the quote endpoint rejects a future date', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    // Assert the validation error itself. The message also proves the rule compares
    // against the app's "today" (frozen to 2026-11-04 in this file), not the real clock.
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->user)->getJson(
        route('payment.quote', ['payment' => $payment, 'date' => now()->addDay()->toDateString()])
    ))->toThrow(
        \Illuminate\Validation\ValidationException::class,
        'before or equal to '.now()->toDateString()
    );
});

// ---------------------------------------------------------------------------
// Payment page
// ---------------------------------------------------------------------------

test('the payment page shows the invoice and a record payment button', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    $this->actingAs($this->user)
        ->get(route('payment.show', $payment))
        ->assertOk()
        ->assertSee($payment->invoice_number)
        ->assertSee('Record Payment');
});

test('the payment page shows the history and hides the button once paid in full', function () {
    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    recordTx($payment, ['amount' => 1000])->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->get(route('payment.show', $payment))
        ->assertOk()
        ->assertSee('Payment History')
        ->assertDontSee('Record Payment');
});

// ---------------------------------------------------------------------------
// Regional access
// ---------------------------------------------------------------------------

test('staff cannot open or pay an invoice from another region', function () {
    $otherRegion = Wilayah::create(['kode' => 'PAY-02', 'nama' => 'Other Payment Region']);
    $staff = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'wilayah_id' => $otherRegion->id,
        'status' => 'active',
    ]);

    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    $this->actingAs($staff)->get(route('payment.show', $payment))->assertForbidden();
    $this->actingAs($staff)
        ->post(route('payment.transactions.store', $payment), [
            'paid_on' => now()->toDateString(),
            'amount' => 100,
            'payment_method' => 'Cash',
        ])
        ->assertForbidden();
    $this->actingAs($staff)
        ->getJson(route('payment.quote', ['payment' => $payment, 'date' => now()->toDateString()]))
        ->assertForbidden();

    expect($payment->fresh()->transactions)->toHaveCount(0);
});

test('staff can record a payment for an invoice in their own region', function () {
    $staff = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'wilayah_id' => $this->wilayah->id,
        'status' => 'active',
    ]);

    $payment = makeUpdatablePayment($this->rental, now()->toDateString());

    $this->actingAs($staff)
        ->post(route('payment.transactions.store', $payment), [
            'paid_on' => now()->toDateString(),
            'amount' => 250,
            'payment_method' => 'Cash',
        ])
        ->assertRedirect(route('payment.show', $payment));

    expect((float) $payment->fresh()->paid_amount)->toBe(250.0);
});