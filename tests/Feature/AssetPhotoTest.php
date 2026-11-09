<?php

/**
 * Place in tests/Feature/AssetPhotoTest.php
 *
 * Covers AssetController@store and @update, including S3 photo handling.
 * Uses Storage::fake('s3') so no real credentials are needed.
 *
 * Tests marked [EXPECTED TO FAIL UNTIL FIXED] describe behaviour the
 * current code does not have yet. They are meant to fail first.
 */

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetPhoto;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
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
    fakeDisk('s3');

    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->wilayah = Wilayah::create(['kode' => 'PH-01', 'nama' => 'Photo Region']);
    $this->otherWilayah = Wilayah::create(['kode' => 'PH-02', 'nama' => 'Other Region']);
    $this->category = AssetCategory::create(['name' => 'Kost']);
});

function photoAssetPayload(object $t, array $overrides = []): array
{
    return array_merge([
        'asset_name'   => 'Photo Asset',
        'asset_cat_id' => $t->category->id,
        'wilayah_id'   => $t->wilayah->id,
        'address'      => 'Some address',
        'status'       => 'Available',
    ], $overrides);
}

function photoUpdatePayload(Asset $asset, array $overrides = []): array
{
    return array_merge([
        'asset_code'   => $asset->asset_code,
        'asset_name'   => $asset->asset_name,
        'asset_cat_id' => $asset->asset_cat_id,
        'wilayah_id'   => $asset->wilayah_id,
        'address'      => $asset->address,
        'status'       => $asset->status,
    ], $overrides);
}

function makePhotoTestAsset(object $t, array $overrides = []): Asset
{
    return Asset::create(array_merge([
        'asset_cat_id' => $t->category->id,
        'wilayah_id'   => $t->wilayah->id,
        'asset_code'   => 'PH-ASSET-' . uniqid(),
        'asset_name'   => 'Existing Asset',
        'address'      => 'Existing Address',
        'status'       => 'Available',
    ], $overrides));
}

function brokenS3Disk(): void
{
    $broken = Mockery::mock(FilesystemAdapter::class);
    $broken->shouldReceive('putFile')->andThrow(new RuntimeException('S3 is down'));

    Storage::set('s3', $broken);
}

// ---------------------------------------------------------------------------
// Create form
// ---------------------------------------------------------------------------

it('renders the create form with multipart encoding and the photo input', function () {
    $this->actingAs($this->admin)
        ->get(route('asset.create'))
        ->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="photos[]"', false);
});

// ---------------------------------------------------------------------------
// Store
// ---------------------------------------------------------------------------

describe('asset store', function () {

    it('stores multiple photos, marks the first as primary and writes files to s3', function () {
        $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this, [
                'photos' => [
                    UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg'),
                    UploadedFile::fake()->create('b.png', 100, 'image/png'),
                ],
            ]))
            ->assertRedirect(route('asset.index'))
            ->assertSessionHasNoErrors();

        $asset = Asset::firstWhere('asset_name', 'Photo Asset');
        $photos = AssetPhoto::where('asset_id', $asset->id)->get();

        expect($photos)->toHaveCount(2)
            ->and($photos->where('is_primary', true))->toHaveCount(1)
            ->and($photos->firstWhere('original_name', 'a.jpg')->is_primary)->toBeTruthy();

        foreach ($photos as $photo) {
            Storage::disk('s3')->assertExists($photo->file_path);
        }
    });

    it('creates an asset without photos', function () {
        $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this))
            ->assertRedirect(route('asset.index'));

        expect(Asset::count())->toBe(1)
            ->and(AssetPhoto::count())->toBe(0);
    });

    it('rejects non-image files', function () {
        $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this, [
                'photos' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('photos.0');

        expect(Asset::count())->toBe(0);
    });

    it('rejects photos larger than 5 MB', function () {
        $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this, [
                'photos' => [UploadedFile::fake()->create('big.jpg', 6000, 'image/jpeg')],
            ]))
            ->assertSessionHasErrors('photos.0');
    });

    it('rejects more than 5 photos', function () {
        $files = array_map(
            fn ($i) => UploadedFile::fake()->create("p{$i}.jpg", 100, 'image/jpeg'),
            range(1, 6)
        );

        $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this, ['photos' => $files]))
            ->assertSessionHasErrors('photos');
    });

    it('requires the core fields', function () {
        $this->actingAs($this->admin)
            ->post(route('asset.store'), [])
            ->assertSessionHasErrors(['asset_name', 'asset_cat_id', 'wilayah_id', 'address', 'status']);
    });

    it('auto-generates sequential asset codes from the category name', function () {
        foreach ([1, 2] as $i) {
            $this->actingAs($this->admin)
                ->post(route('asset.store'), photoAssetPayload($this, ['asset_name' => "Kost {$i}"]));
        }

        expect(Asset::orderBy('id')->pluck('asset_code')->all())->toBe(['Kost#1', 'Kost#2']);
    });

    it('[EXPECTED TO FAIL UNTIL FIXED] never reuses the code of a soft-deleted asset', function () {
        $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this, ['asset_name' => 'First']));

        Asset::firstWhere('asset_name', 'First')->delete();

        $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this, ['asset_name' => 'Second']));

        expect(Asset::firstWhere('asset_name', 'Second')->asset_code)->toBe('Kost#2');
    });

    it('rejects a duplicate manual asset code', function () {
        makePhotoTestAsset($this, ['asset_code' => 'DUP-1']);

        $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this, ['asset_code' => 'DUP-1']))
            ->assertSessionHasErrors('asset_code');
    });

    it('forces staff to create assets in their own wilayah', function () {
        $staff = User::factory()->create([
            'role'       => User::ROLE_STAFF,
            'wilayah_id' => $this->wilayah->id,
        ]);

        $this->actingAs($staff)
            ->post(route('asset.store'), photoAssetPayload($this, [
                'wilayah_id' => $this->otherWilayah->id, // tampered
            ]))
            ->assertRedirect(route('asset.index'));

        expect(Asset::firstWhere('asset_name', 'Photo Asset')->wilayah_id)
            ->toBe($this->wilayah->id);
    });

    it('[EXPECTED TO FAIL UNTIL FIXED] does not report success when the s3 upload fails', function () {
        brokenS3Disk();

        $response = $this->actingAs($this->admin)
            ->post(route('asset.store'), photoAssetPayload($this, [
                'photos' => [UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg')],
            ]));

        $response->assertSessionMissing('success');
        $response->assertSessionHas('error');
        expect(Asset::count())->toBe(0);   // rolled back, same as update()
    });

});

// ---------------------------------------------------------------------------
// Update
// ---------------------------------------------------------------------------

describe('asset update', function () {

    it('updates the asset fields', function () {
        $asset = makePhotoTestAsset($this);

        $this->actingAs($this->admin)
            ->put(route('asset.update', $asset), photoUpdatePayload($asset, [
                'asset_name' => 'Renamed Asset',
                'status'     => 'Maintenance',
            ]))
            ->assertRedirect(route('asset.index'))
            ->assertSessionHasNoErrors();

        $asset->refresh();

        expect($asset->asset_name)->toBe('Renamed Asset')
            ->and($asset->status)->toBe('Maintenance');
    });

    it('accepts its own asset code but rejects another asset\'s code', function () {
        $asset = makePhotoTestAsset($this, ['asset_code' => 'MINE-1']);
        makePhotoTestAsset($this, ['asset_code' => 'THEIRS-1']);

        $this->actingAs($this->admin)
            ->put(route('asset.update', $asset), photoUpdatePayload($asset))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->put(route('asset.update', $asset), photoUpdatePayload($asset, ['asset_code' => 'THEIRS-1']))
            ->assertSessionHasErrors('asset_code');
    });

    it('makes the first uploaded photo primary when the asset has none', function () {
        $asset = makePhotoTestAsset($this);

        $this->actingAs($this->admin)
            ->put(route('asset.update', $asset), photoUpdatePayload($asset, [
                'photos' => [
                    UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg'),
                    UploadedFile::fake()->create('b.jpg', 100, 'image/jpeg'),
                ],
            ]))
            ->assertRedirect(route('asset.index'));

        $photos = $asset->photos()->get();

        expect($photos)->toHaveCount(2)
            ->and($photos->where('is_primary', true))->toHaveCount(1);

        foreach ($photos as $photo) {
            Storage::disk('s3')->assertExists($photo->file_path);
        }
    });

    it('keeps the existing primary photo when more photos are added', function () {
        $asset = makePhotoTestAsset($this);

        $existing = AssetPhoto::create([
            'asset_id'      => $asset->id,
            'file_path'     => 'assets/photos/' . $asset->id . '/old.jpg',
            'original_name' => 'old.jpg',
            'mime_type'     => 'image/jpeg',
            'file_size'     => 1000,
            'is_primary'    => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('asset.update', $asset), photoUpdatePayload($asset, [
                'photos' => [UploadedFile::fake()->create('new.jpg', 100, 'image/jpeg')],
            ]));

        expect($asset->photos()->count())->toBe(2)
            ->and($asset->photos()->where('is_primary', true)->count())->toBe(1)
            ->and($existing->fresh()->is_primary)->toBeTruthy();
    });

    it('rejects invalid photo files on update', function () {
        $asset = makePhotoTestAsset($this);

        $this->actingAs($this->admin)
            ->put(route('asset.update', $asset), photoUpdatePayload($asset, [
                'photos' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('photos.0');
    });

    it('rolls back the asset changes and shows an error when the s3 upload fails', function () {
        $asset = makePhotoTestAsset($this, ['asset_name' => 'Before']);

        brokenS3Disk();

        $this->actingAs($this->admin)
            ->from(route('asset.edit', $asset))
            ->put(route('asset.update', $asset), photoUpdatePayload($asset, [
                'asset_name' => 'After',
                'photos'     => [UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg')],
            ]))
            ->assertRedirect(route('asset.edit', $asset))
            ->assertSessionHas('error');

        expect($asset->fresh()->asset_name)->toBe('Before')
            ->and(AssetPhoto::count())->toBe(0);
    });

    it('blocks staff from updating an asset in another region', function () {
        $staff = User::factory()->create([
            'role'       => User::ROLE_STAFF,
            'wilayah_id' => $this->wilayah->id,
        ]);
        $foreign = makePhotoTestAsset($this, ['wilayah_id' => $this->otherWilayah->id]);

        $this->actingAs($staff)
            ->put(route('asset.update', $foreign), photoUpdatePayload($foreign, ['asset_name' => 'Hacked']))
            ->assertForbidden();

        expect($foreign->fresh()->asset_name)->toBe('Existing Asset');
    });

    it('ignores a tampered wilayah_id from staff', function () {
        $staff = User::factory()->create([
            'role'       => User::ROLE_STAFF,
            'wilayah_id' => $this->wilayah->id,
        ]);
        $asset = makePhotoTestAsset($this);

        $this->actingAs($staff)
            ->put(route('asset.update', $asset), photoUpdatePayload($asset, [
                'wilayah_id' => $this->otherWilayah->id,
            ]));

        expect($asset->fresh()->wilayah_id)->toBe($this->wilayah->id);
    });

});

// ---------------------------------------------------------------------------
// Display
// ---------------------------------------------------------------------------

describe('asset pages with photos', function () {

    it('renders the show and edit pages for an asset that has photos', function () {
        $asset = makePhotoTestAsset($this);

        AssetPhoto::create([
            'asset_id'      => $asset->id,
            'file_path'     => 'assets/photos/' . $asset->id . '/x.jpg',
            'original_name' => 'x.jpg',
            'mime_type'     => 'image/jpeg',
            'file_size'     => 1000,
            'is_primary'    => true,
        ]);

        $this->actingAs($this->admin)->get(route('asset.show', $asset))->assertOk();
        $this->actingAs($this->admin)->get(route('asset.edit', $asset))->assertOk();
    });

});