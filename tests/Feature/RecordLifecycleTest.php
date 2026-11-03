<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;

// ---------------------------------------------------------------------------
// Shared helpers
// ---------------------------------------------------------------------------

function lifecycleSetup(): array
{
    $wilayah  = Wilayah::create(['kode' => 'LC-01', 'nama' => 'Lifecycle Region']);
    $category = AssetCategory::create(['name' => 'Lifecycle Category']);

    $asset = Asset::create([
        'asset_cat_id' => $category->id,
        'wilayah_id'   => $wilayah->id,
        'asset_code'   => 'LC-ASSET-001',
        'asset_name'   => 'Lifecycle Asset',
        'address'      => 'Lifecycle Address',
        'status'       => 'Occupied',
    ]);

    $tenant = Tenant::create([
        'tenant_code' => 'LC-TENANT-001',
        'name'        => 'Lifecycle Tenant',
        'nik'         => '6666666666666666',
        'phone'       => '08166666666',
    ]);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    return compact('wilayah', 'category', 'asset', 'tenant', 'admin');
}

function makeActiveRental(Asset $asset, Tenant $tenant): Rental
{
    return Rental::create([
        'asset_id'        => $asset->id,
        'tenant_id'       => $tenant->id,
        'contract_number' => 'CTR-LC-' . uniqid(),
        'billing_cycle'   => 'Monthly',
        'start_date'      => now()->subMonth()->toDateString(),
        'end_date'        => now()->addMonth()->toDateString(),
        'price'           => 1000,
        'deposit'         => 0,
        'status'          => 'Active',
    ]);
}

function makeFinishedRental(Asset $asset, Tenant $tenant): Rental
{
    return Rental::create([
        'asset_id'        => $asset->id,
        'tenant_id'       => $tenant->id,
        'contract_number' => 'CTR-LC-' . uniqid(),
        'billing_cycle'   => 'Monthly',
        'start_date'      => now()->subMonths(3)->toDateString(),
        'end_date'        => now()->subMonth()->toDateString(),
        'price'           => 1000,
        'deposit'         => 0,
        'status'          => 'Finished',
    ]);
}

// ---------------------------------------------------------------------------
// Asset deletion rules
// ---------------------------------------------------------------------------

describe('asset deletion', function () {

    it('blocks deletion of an asset with an active rental', function () {
        ['asset' => $asset, 'tenant' => $tenant, 'admin' => $admin] = lifecycleSetup();

        makeActiveRental($asset, $tenant);

        $this->actingAs($admin)
            ->delete(route('asset.destroy', $asset))
            ->assertRedirect(route('asset.show', $asset))
            ->assertSessionHasErrors('delete');

        // Asset should still exist (not soft-deleted)
        expect(Asset::withTrashed()->find($asset->id)?->deleted_at)->toBeNull();
    });

    it('allows soft-deletion of an asset with only finished rentals', function () {
        ['asset' => $asset, 'tenant' => $tenant, 'admin' => $admin] = lifecycleSetup();

        $asset->update(['status' => 'Available']);
        makeFinishedRental($asset, $tenant);

        $this->actingAs($admin)
            ->delete(route('asset.destroy', $asset))
            ->assertRedirect(route('asset.index'));

        expect(Asset::withTrashed()->find($asset->id)?->deleted_at)->not->toBeNull();
    });

    it('allows soft-deletion of an asset with no rental history', function () {
        ['asset' => $asset, 'admin' => $admin] = lifecycleSetup();

        $asset->update(['status' => 'Available']);

        $this->actingAs($admin)
            ->delete(route('asset.destroy', $asset))
            ->assertRedirect(route('asset.index'));

        expect(Asset::withTrashed()->find($asset->id)?->deleted_at)->not->toBeNull();
    });

    it('preserves rental history after an asset is soft-deleted', function () {
        ['asset' => $asset, 'tenant' => $tenant, 'admin' => $admin] = lifecycleSetup();

        $asset->update(['status' => 'Available']);
        $rental = makeFinishedRental($asset, $tenant);

        $this->actingAs($admin)->delete(route('asset.destroy', $asset));

        // The rental record must still be in the database
        expect(Rental::find($rental->id))->not->toBeNull()
            ->and($rental->fresh()->asset_id)->toBe($asset->id);
    });

});

// ---------------------------------------------------------------------------
// Tenant deletion rules
// ---------------------------------------------------------------------------

describe('tenant deletion', function () {

    it('blocks deletion of a tenant with an active rental', function () {
        ['asset' => $asset, 'tenant' => $tenant, 'admin' => $admin] = lifecycleSetup();

        makeActiveRental($asset, $tenant);

        $this->actingAs($admin)
            ->delete(route('tenant.destroy', $tenant))
            ->assertRedirect(route('tenant.show', $tenant))
            ->assertSessionHasErrors('delete');

        expect(Tenant::withTrashed()->find($tenant->id)?->deleted_at)->toBeNull();
    });

    it('allows soft-deletion of a tenant with only finished rentals', function () {
        ['asset' => $asset, 'tenant' => $tenant, 'admin' => $admin] = lifecycleSetup();

        $asset->update(['status' => 'Available']);
        makeFinishedRental($asset, $tenant);

        $this->actingAs($admin)
            ->delete(route('tenant.destroy', $tenant))
            ->assertRedirect(route('tenant.index'));

        expect(Tenant::withTrashed()->find($tenant->id)?->deleted_at)->not->toBeNull();
    });

    it('allows soft-deletion of a tenant with no rental history', function () {
        ['tenant' => $tenant, 'admin' => $admin] = lifecycleSetup();

        $this->actingAs($admin)
            ->delete(route('tenant.destroy', $tenant))
            ->assertRedirect(route('tenant.index'));

        expect(Tenant::withTrashed()->find($tenant->id)?->deleted_at)->not->toBeNull();
    });

    it('preserves rental history after a tenant is soft-deleted', function () {
        ['asset' => $asset, 'tenant' => $tenant, 'admin' => $admin] = lifecycleSetup();

        $asset->update(['status' => 'Available']);
        $rental = makeFinishedRental($asset, $tenant);

        $this->actingAs($admin)->delete(route('tenant.destroy', $tenant));

        expect(Rental::find($rental->id))->not->toBeNull()
            ->and($rental->fresh()->tenant_id)->toBe($tenant->id);
    });

});

// ---------------------------------------------------------------------------
// Migration rollback integrity (clean migrate → rollback → migrate)
// ---------------------------------------------------------------------------

describe('migration rollback integrity', function () {

    it('can rollback and re-run the indexes migration without errors', function () {
        // The indexes migration was the last one applied
        $rollback = \Artisan::call('migrate:rollback', ['--step' => 1, '--no-interaction' => true]);
        expect($rollback)->toBe(0);

        $migrate = \Artisan::call('migrate', ['--no-interaction' => true]);
        expect($migrate)->toBe(0);
    });

});
