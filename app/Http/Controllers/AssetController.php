<?php

namespace App\Http\Controllers;

use App\Http\Requests\Asset\StoreAssetRequest;
use App\Http\Requests\Asset\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AssetController extends Controller
{
    private const CODE_RETRIES = 3;

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = $this->visibleAssets();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('asset_code', 'like', '%' . $request->search . '%')
                    ->orWhere('asset_name', 'like', '%' . $request->search . '%')
                    ->orWhere('address', 'like', '%' . $request->search . '%');
            });
        }

        if ($user->hasGlobalAccess() && $request->filled('wilayah')) {
            $query->where('wilayah_id', $request->wilayah);
        }

        $assets = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('asset.index', compact('assets'));
    }

    public function create()
    {
        $this->ensureStaffHasRegion();

        $wilayah = Wilayah::query()
            ->when(Auth::user()->isStaff(), fn ($query) => $query->whereKey(Auth::user()->wilayah_id))
            ->get();
        $categories = AssetCategory::all();

        return view('asset.create', compact('wilayah', 'categories'));
    }

    public function store(StoreAssetRequest $request)
    {
        $user = Auth::user();
        $this->ensureStaffHasRegion();

        $data = $request->validated();

        $photos = $request->file('photos', []);
        unset($data['photos']);

        if ($user->isStaff()) {
            $data['wilayah_id'] = $user->wilayah_id;
        }

        $uploaded = [];

        try {
            $this->createAsset($data, $photos, $uploaded);
        } catch (\Throwable $e) {
            $this->discardUploadedFiles($uploaded);
            $this->logStorageFailure('Asset creation or photo upload failed', $e, [
                'asset_name' => $data['asset_name'] ?? null,
            ]);

            return back()
                ->withInput($request->except('photos'))
                ->with('error', 'Asset could not be created. Please check the application logs.');
        }

        return redirect()
            ->route('asset.index')
            ->with('success', 'Asset created successfully.');
    }

    public function show(Asset $asset)
    {
        $this->authorizeAsset($asset);

        $asset->load([
            'photos',
            'rentals' => fn ($query) => $query->with([
                'tenantWithTrashed',
                'payments' => fn ($q) => $q->orderBy('due_date'),
            ])->orderByDesc('start_date'),
        ]);

        $today = Carbon::today();

        $currentRental = $asset->rentals
            ->first(function ($rental) use ($today) {
                $start = Carbon::parse($rental->start_date);
                $end = $rental->end_date ? Carbon::parse($rental->end_date) : null;

                return $start->lte($today) && ($end === null || $end->gte($today));
            });

        $rentalHistory = $asset->rentals->values();

        return view('asset.show', compact('asset', 'currentRental', 'rentalHistory'));
    }

    public function edit(Asset $asset)
    {
        $this->authorizeAsset($asset);

        $wilayah = Wilayah::query()
            ->when(
                Auth::user()->isStaff(),
                fn ($query) => $query->whereKey(Auth::user()->wilayah_id)
            )
            ->get();

        $categories = AssetCategory::all();

        $asset->load('photos');

        return view('asset.edit', compact('asset', 'wilayah', 'categories'));
    }

    public function update(UpdateAssetRequest $request, Asset $asset)
    {
        $this->authorizeAsset($asset);

        $data = $request->validated();

        if (Auth::user()->isStaff()) {
            $data['wilayah_id'] = Auth::user()->wilayah_id;
        }

        $photos = $request->file('photos', []);
        unset($data['photos']);

        $uploaded = [];

        try {
            DB::transaction(function () use ($asset, $data, $photos, &$uploaded) {
                $asset->update($data);
                $this->storePhotos($asset, $photos, $uploaded);
            });
        } catch (\Throwable $e) {
            $this->discardUploadedFiles($uploaded);
            $this->logStorageFailure('Asset update or photo upload failed', $e, [
                'asset_id' => $asset->id,
            ]);

            return back()
                ->withInput($request->except('photos'))
                ->with('error', 'Asset update failed. Please check the application logs.');
        }

        return redirect()
            ->route('asset.index')
            ->with('success', 'Asset updated successfully.');
    }

    public function destroy(Asset $asset)
    {
        $this->authorizeAsset($asset);

        $hasActiveRental = $asset->rentals()->where('status', 'Active')->exists();

        if ($hasActiveRental) {
            return redirect()
                ->route('asset.show', $asset)
                ->withErrors(['delete' => 'This asset cannot be deleted because it has an active rental contract.']);
        }

        $asset->delete();

        return redirect()
            ->route('asset.index')
            ->with('success', 'Asset deleted successfully.');
    }


    private function visibleAssets(): Builder
    {
        $user = Auth::user();
        $query = Asset::query();

        if ($user->isStaff()) {
            $user->wilayah_id
                ? $query->where('wilayah_id', $user->wilayah_id)
                : $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function authorizeAsset(Asset $asset): void
    {
        $user = Auth::user();

        if (
            $user->isStaff()
            && (! $user->wilayah_id || (int) $asset->wilayah_id !== (int) $user->wilayah_id)
        ) {
            abort(403);
        }
    }

    private function ensureStaffHasRegion(): void
    {
        $user = Auth::user();

        abort_if(
            $user->isStaff() && ! $user->wilayah_id,
            403,
            'Your account is not assigned to a region.'
        );
    }

    private function createAsset(array $data, array $photos, array &$uploaded): Asset
    {
        $autoCode = blank($data['asset_code'] ?? null);

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $photos, $autoCode, &$uploaded) {
                    if ($autoCode) {
                        $data['asset_code'] = $this->nextAssetCode((int) $data['asset_cat_id']);
                    }

                    $asset = Asset::create($data);
                    $this->storePhotos($asset, $photos, $uploaded);

                    return $asset;
                });
            } catch (UniqueConstraintViolationException $e) {
                if (! $autoCode || $attempt >= self::CODE_RETRIES) {
                    throw $e;
                }
            }
        }
    }

    private function nextAssetCode(int $categoryId): string
    {
        $category = AssetCategory::findOrFail($categoryId);
        $prefix = preg_replace('/\s+/', '', $category->name);
        $pattern = '/^' . preg_quote($prefix, '/') . '#(\d+)$/';

        $last = Asset::withTrashed()
            ->where('asset_code', 'like', $prefix . '#%')
            ->lockForUpdate()
            ->pluck('asset_code')
            ->map(fn ($code) => preg_match($pattern, $code, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return $prefix . '#' . ($last + 1);
    }

    private function storePhotos(Asset $asset, array $files, array &$uploaded): void
    {
        if ($files === []) {
            return;
        }

        $hasPrimary = $asset->photos()->where('is_primary', true)->exists();

        foreach ($files as $file) {
            $path = Storage::disk('s3')->putFile('assets/photos/' . $asset->id, $file);

            if (! $path) {
                throw new \RuntimeException(
                    'S3 returned an empty path for ' . $file->getClientOriginalName()
                );
            }

            $uploaded[] = $path;

            $asset->photos()->create([
                'file_path'     => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getMimeType(),
                'file_size'     => $file->getSize(),
                'is_primary'    => ! $hasPrimary,
            ]);

            $hasPrimary = true;
        }
    }

    private function discardUploadedFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            Storage::disk('s3')->delete($paths);
        } catch (\Throwable $e) {
            Log::warning('Could not remove orphaned asset photos from S3', [
                'paths'   => $paths,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function logStorageFailure(string $message, \Throwable $e, array $context = []): void
    {
        $aws = null;
        for ($previous = $e; $previous !== null; $previous = $previous->getPrevious()) {
            if ($previous instanceof \Aws\Exception\AwsException) {
                $aws = $previous;
                break;
            }
        }

        Log::error($message, $context + [
            'message'   => $e->getMessage(),
            'previous'  => $e->getPrevious()?->getMessage(),
            'aws_code'  => $aws?->getAwsErrorCode(),
            'exception' => $e,
        ]);
    }
}
