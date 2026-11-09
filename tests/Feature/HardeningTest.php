<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\SystemStatusSynchronizer;

function hardeningAdmin(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'email'    => 'admin@example.test',
        'password' => 'correct-password',
        'role'     => User::ROLE_ADMIN,
        'status'   => 'active',
    ], $overrides));
}

// ---------------------------------------------------------------------------
// Login
// ---------------------------------------------------------------------------

describe('login', function () {

    it('blocks further attempts after 5 failures, even with the right password', function () {
        hardeningAdmin();

        foreach (range(1, 5) as $i) {
            $this->post(route('login'), ['email' => 'admin@example.test', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login'), ['email' => 'admin@example.test', 'password' => 'correct-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    });

    it('lets an admin in even when the status refresh throws', function () {
        $admin = hardeningAdmin();

        $this->mock(SystemStatusSynchronizer::class, function ($mock) {
            $mock->shouldReceive('sync')->andThrow(new RuntimeException('sync exploded'));
        });

        $this->post(route('login'), ['email' => 'admin@example.test', 'password' => 'correct-password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    });

    it('does not log in an inactive user', function () {
        hardeningAdmin(['status' => 'inactive']);

        $this->post(route('login'), ['email' => 'admin@example.test', 'password' => 'correct-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    });

});

// ---------------------------------------------------------------------------
// Routes
// ---------------------------------------------------------------------------

describe('payment routes', function () {

    it('has no direct create, edit, update or delete routes for invoices', function () {
        foreach (['payment.create', 'payment.store', 'payment.edit', 'payment.update', 'payment.destroy'] as $name) {
            expect(Route::has($name))->toBeFalse();
        }

        foreach (['payment.index', 'payment.show', 'payment.quote', 'payment.transactions.store'] as $name) {
            expect(Route::has($name))->toBeTrue();
        }
    });

    it('returns 404, not 500, for /payment/create', function () {
        $this->actingAs(hardeningAdmin())
            ->get('/payment/create')
            ->assertNotFound();
    });

});

// ---------------------------------------------------------------------------
// Staff without a region
// ---------------------------------------------------------------------------

describe('staff without an assigned wilayah', function () {

    beforeEach(function () {
        $this->wilayah = Wilayah::create(['kode' => 'HD-01', 'nama' => 'Hardening Region']);
        $this->category = AssetCategory::create(['name' => 'Kost']);

        $this->asset = Asset::create([
            'asset_cat_id' => $this->category->id,
            'wilayah_id'   => $this->wilayah->id,
            'asset_code'   => 'HD-ASSET-1',
            'asset_name'   => 'Hidden Asset',
            'address'      => 'Somewhere',
            'status'       => 'Available',
        ]);

        $this->orphanStaff = User::factory()->create([
            'role'       => User::ROLE_STAFF,
            'wilayah_id' => null,
            'status'     => 'active',
        ]);
    });

    it('sees no assets in the list', function () {
        $this->actingAs($this->orphanStaff)
            ->get(route('asset.index'))
            ->assertOk()
            ->assertDontSee('Hidden Asset');
    });

    it('cannot open, edit or delete an asset', function () {
        $this->actingAs($this->orphanStaff)->get(route('asset.show', $this->asset))->assertForbidden();
        $this->actingAs($this->orphanStaff)->get(route('asset.edit', $this->asset))->assertForbidden();
        $this->actingAs($this->orphanStaff)->delete(route('asset.destroy', $this->asset))->assertForbidden();

        expect(Asset::find($this->asset->id))->not->toBeNull();
    });

    it('cannot open the create form or create an asset', function () {
        $this->actingAs($this->orphanStaff)->get(route('asset.create'))->assertForbidden();

        $this->actingAs($this->orphanStaff)
            ->post(route('asset.store'), [
                'asset_name'   => 'Should Not Exist',
                'asset_cat_id' => $this->category->id,
                'wilayah_id'   => $this->wilayah->id,
                'address'      => 'Nowhere',
                'status'       => 'Available',
            ])
            ->assertForbidden();

        expect(Asset::where('asset_name', 'Should Not Exist')->exists())->toBeFalse();
    });

});