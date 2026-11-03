<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;

beforeEach(function () {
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
    $this->rental = Rental::create([
        'asset_id' => $this->asset->id,
        'tenant_id' => $this->tenant->id,
        'contract_number' => 'CTR-2026-09-09991',
        'billing_cycle' => 'Monthly',
        'start_date' => now()->subMonth()->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
        'price' => 1000,
        'deposit' => 0,
        'status' => 'Active',
    ]);
});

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

test('a payment update with an amount requires a payment date', function () {
    $payment = makeUpdatablePayment($this->rental, now()->addDay()->toDateString());

    $this->actingAs($this->user)
        ->put(route('payment.update', $payment), [
            'paid_amount' => 400,
            'payment_date' => null,
            'payment_method' => 'Cash',
        ])
        ->assertSessionHasErrors('payment_date');

    expect((float) $payment->fresh()->paid_amount)->toBe(0.0);
});

test('settling a partial payment updates the existing invoice and retains its penalty', function () {
    $payment = makeUpdatablePayment($this->rental, now()->subDays(8)->toDateString());
    $payment->refreshOverdueStatus();

    $this->actingAs($this->user)
        ->put(route('payment.update', $payment), [
            'paid_amount' => 1000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Transfer',
        ])
        ->assertRedirect(route('payment.show', $payment));

    $payment = $payment->fresh();

    expect(Payment::count())->toBe(1)
        ->and($payment->status)->toBe('Paid')
        ->and((float) $payment->paid_amount)->toBe(1000.0)
        ->and((float) $payment->penalty)->toBe(50.0)
        ->and((float) $payment->total_payment)->toBe(1050.0)
        ->and((float) $payment->remaining_amount)->toBe(0.0);
});

test('a full payment before overdue status has no penalty', function () {
    $payment = makeUpdatablePayment($this->rental, now()->addDay()->toDateString());

    $this->actingAs($this->user)
        ->put(route('payment.update', $payment), [
            'paid_amount' => 1000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Cash',
        ])
        ->assertRedirect(route('payment.show', $payment));

    $payment = $payment->fresh();

    expect($payment->status)->toBe('Paid')
        ->and((float) $payment->penalty)->toBe(0.0)
        ->and((float) $payment->total_payment)->toBe(1000.0)
        ->and((float) $payment->remaining_amount)->toBe(0.0);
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
        'total_payment' => 0,
        'remaining_amount' => 1000,
        'status' => 'Unpaid',
    ]);
}
