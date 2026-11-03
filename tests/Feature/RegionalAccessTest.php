<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;

beforeEach(function () {
    $this->category = AssetCategory::create(['name' => 'Category Test']);
    $this->north = Wilayah::create(['kode' => 'NORTH', 'nama' => 'North Region']);
    $this->south = Wilayah::create(['kode' => 'SOUTH', 'nama' => 'South Region']);

    $this->northAsset = makeAsset($this->category, $this->north, 'North Asset');
    $this->southAsset = makeAsset($this->category, $this->south, 'South Asset');

    $this->northTenant = makeTenant('North Tenant', '1111111111111111');
    $this->southTenant = makeTenant('South Tenant', '2222222222222222');

    $this->northRental = makeRental($this->northAsset, $this->northTenant, 'CTR-2026-09-00001');
    $this->southRental = makeRental($this->southAsset, $this->southTenant, 'CTR-2026-09-00002');

    $this->northPayment = makePayment($this->northRental, 'INV-2026-09-00001');
    $this->southPayment = makePayment($this->southRental, 'INV-2026-09-00002');

    $this->staff = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'wilayah_id' => $this->north->id,
    ]);
});

test('staff lists and dashboard are limited to their assigned region', function () {
    $this->actingAs($this->staff)
        ->get(route('asset.index'))
        ->assertOk()
        ->assertSee('North Asset')
        ->assertDontSee('South Asset');

    $this->actingAs($this->staff)
        ->get(route('rental.index'))
        ->assertOk()
        ->assertSee('North Tenant')
        ->assertDontSee('South Tenant');

    $this->actingAs($this->staff)
        ->get(route('tenant.index'))
        ->assertOk()
        ->assertSee('North Tenant')
        ->assertDontSee('South Tenant');

    $this->actingAs($this->staff)
        ->get(route('payment.index'))
        ->assertOk()
        ->assertSee('INV-2026-09-00001')
        ->assertDontSee('INV-2026-09-00002');

    $this->actingAs($this->staff)
        ->get(route('dashboard', ['wilayah_id' => $this->south->id]))
        ->assertOk()
        ->assertSee('North Region')
        ->assertDontSee('South Region');
});

test('staff cannot access records from another region', function () {
    $this->actingAs($this->staff)
        ->get(route('asset.show', $this->southAsset))
        ->assertForbidden();

    $this->actingAs($this->staff)
        ->get(route('rental.show', $this->southRental))
        ->assertForbidden();

    $this->actingAs($this->staff)
        ->get(route('tenant.show', $this->southTenant))
        ->assertForbidden();

    $this->actingAs($this->staff)
        ->get(route('payment.show', $this->southPayment))
        ->assertForbidden();
});

function makeAsset(AssetCategory $category, Wilayah $wilayah, string $name): Asset
{
    return Asset::create([
        'asset_cat_id' => $category->id,
        'wilayah_id' => $wilayah->id,
        'asset_code' => str($name)->slug()->upper()->toString(),
        'asset_name' => $name,
        'address' => "Address for {$name}",
        'status' => 'Available',
    ]);
}

function makeTenant(string $name, string $nik): Tenant
{
    return Tenant::create([
        'tenant_code' => str($name)->slug()->upper()->toString(),
        'name' => $name,
        'nik' => $nik,
        'phone' => '08123456789',
    ]);
}

function makeRental(Asset $asset, Tenant $tenant, string $contractNumber): Rental
{
    return Rental::create([
        'asset_id' => $asset->id,
        'tenant_id' => $tenant->id,
        'contract_number' => $contractNumber,
        'billing_cycle' => 'Monthly',
        'start_date' => now()->subDay()->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
        'price' => 1000,
        'deposit' => 0,
        'status' => 'Active',
    ]);
}

function makePayment(Rental $rental, string $invoiceNumber): Payment
{
    return Payment::create([
        'rental_id' => $rental->id,
        'invoice_number' => $invoiceNumber,
        'due_date' => now()->addWeek()->toDateString(),
        'invoice_amount' => 1000,
        'paid_amount' => 0,
        'penalty' => 0,
        'remaining_amount' => 1000,
        'status' => 'Unpaid',
    ]);
}
