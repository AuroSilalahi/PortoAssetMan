<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->wilayah = Wilayah::create(['kode' => 'WIL-01', 'nama' => 'Wilayah Test']);
    $this->category = AssetCategory::create(['name' => 'Category Test']);

    $this->asset = Asset::create([
        'asset_cat_id' => $this->category->id,
        'wilayah_id' => $this->wilayah->id,
        'asset_code' => 'AST-001',
        'asset_name' => 'Test Asset 1',
        'address' => 'Test Address',
        'status' => 'Occupied',
    ]);

    $this->tenant = Tenant::create([
        'tenant_code' => 'TNT-001',
        'name' => 'John Doe',
        'nik' => '1234567890123456',
        'phone' => '08123456789',
        'address' => 'Tenant Address',
    ]);
});

test('syncStatuses marks expired rentals as Finished and updates asset status to Available', function () {
    $rental = Rental::create([
        'asset_id' => $this->asset->id,
        'tenant_id' => $this->tenant->id,
        'contract_number' => 'CTR-2025-01-00001',
        'billing_cycle' => 'Monthly',
        'start_date' => now()->subMonths(6)->toDateString(),
        'end_date' => now()->subMonths(1)->toDateString(),
        'price' => 1000000,
        'deposit' => 0,
        'status' => 'Active',
    ]);

    expect($this->asset->fresh()->status)->toBe('Occupied');

    Rental::syncStatuses();

    expect($rental->fresh()->status)->toBe('Finished')
        ->and($this->asset->fresh()->status)->toBe('Available');
});

test('login triggers status synchronization', function () {
    $user = User::factory()->create([
        'email' => 'admin@test.com',
        'password' => bcrypt('password123'),
        'status' => 'active',
        'role' => User::ROLE_ADMIN,
    ]);

    $rental = Rental::create([
        'asset_id' => $this->asset->id,
        'tenant_id' => $this->tenant->id,
        'contract_number' => 'CTR-2025-01-00002',
        'billing_cycle' => 'Monthly',
        'start_date' => now()->subMonths(6)->toDateString(),
        'end_date' => now()->subMonths(2)->toDateString(),
        'price' => 1000000,
        'deposit' => 0,
        'status' => 'Active',
    ]);

    $response = $this->post('/login', [
        'email' => 'admin@test.com',
        'password' => 'password123',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);

    expect($rental->fresh()->status)->toBe('Finished')
        ->and($this->asset->fresh()->status)->toBe('Available');
});

test('admin login refreshes overdue payment statuses', function () {
    $user = User::factory()->create([
        'email' => 'admin@test.com',
        'password' => bcrypt('password123'),
        'status' => 'active',
        'role' => User::ROLE_ADMIN,
    ]);

    $rental = Rental::create([
        'asset_id' => $this->asset->id,
        'tenant_id' => $this->tenant->id,
        'contract_number' => 'CTR-2025-01-00003',
        'billing_cycle' => 'Monthly',
        // Monthly grace is 7 days: started 10 days ago → 3 late days
        'start_date' => now()->subDays(10)->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
        'price' => 1000,
        'deposit' => 0,
        'status' => 'Active',
    ]);

    $payment = Payment::create([
        'rental_id' => $rental->id,
        'invoice_number' => 'INV-2025-01-00001',
        'due_date' => now()->subDays(3)->toDateString(),
        'invoice_amount' => 1000,
        'paid_amount' => 0,
        'penalty' => 0,
        'remaining_amount' => 1000,
        'status' => 'Unpaid',
    ]);

    $this->post('/login', [
        'email' => 'admin@test.com',
        'password' => 'password123',
    ])->assertRedirect('/dashboard');

    expect($payment->fresh()->status)->toBe('Overdue')
        ->and((float) $payment->fresh()->penalty)->toBe(30.0);   // 3 late days x 1% of 1,000
});

test('creating rental with past end date sets status to Finished and asset remains Available', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $this->asset->update(['status' => 'Available']);

    $response = $this->actingAs($user)->post(route('rental.store'), [
        'asset_id' => $this->asset->id,
        'use_existing_tenant' => 1,
        'existing_tenant_id' => $this->tenant->id,
        'billing_cycle' => 'Monthly',
        'price' => 1500000,
        'deposit' => 0,
        'start_date' => now()->subMonths(4)->format('Y-m-d'),
        'end_date' => now()->subMonths(1)->format('Y-m-d'),
        'receive_payment' => 0,
    ]);

    $response->assertRedirect(route('rental.index'));

    $createdRental = Rental::where('asset_id', $this->asset->id)->latest('id')->first();

    expect($createdRental->status)->toBe('Finished')
        ->and($this->asset->fresh()->status)->toBe('Available');
});

test('each manually created renewal receives a separate invoice due after its own grace period', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $this->asset->update(['status' => 'Available']);

    $firstStart = now()->subMonth()->toDateString();
    $secondStart = now()->toDateString();

    // First contract, paid in full on its start date so the tenant owes nothing.
    $this->actingAs($user)->post(route('rental.store'), [
        'asset_id' => $this->asset->id,
        'use_existing_tenant' => 1,
        'existing_tenant_id' => $this->tenant->id,
        'billing_cycle' => 'Monthly',
        'price' => 1500000,
        'deposit' => 0,
        'start_date' => $firstStart,
        'end_date' => now()->subDay()->toDateString(),
        'receive_payment' => 1,
        'paid_amount' => 1500000,
        'payment_date' => $firstStart,
        'payment_method' => 'Cash',
    ])->assertRedirect(route('rental.index'));

    // Renewal
    $this->actingAs($user)->post(route('rental.store'), [
        'asset_id' => $this->asset->id,
        'use_existing_tenant' => 1,
        'existing_tenant_id' => $this->tenant->id,
        'billing_cycle' => 'Monthly',
        'price' => 1600000,
        'deposit' => 0,
        'start_date' => $secondStart,
        'end_date' => now()->addMonth()->toDateString(),
        'receive_payment' => 0,
    ])->assertRedirect(route('rental.index'));

    $payments = Payment::query()->orderBy('id')->get();

    // due_date is the last penalty-free day: rental start date + 7 days (Monthly).
    expect($payments)->toHaveCount(2)
        ->and($payments[0]->due_date->toDateString())
        ->toBe(\Illuminate\Support\Carbon::parse($firstStart)->addDays(7)->toDateString())
        ->and($payments[1]->due_date->toDateString())
        ->toBe(\Illuminate\Support\Carbon::parse($secondStart)->addDays(7)->toDateString())
        ->and($payments[0]->status)->toBe('Paid')
        ->and($payments[1]->status)->toBe('Unpaid')
        ->and($payments[0]->invoice_number)->not->toBe($payments[1]->invoice_number);
});