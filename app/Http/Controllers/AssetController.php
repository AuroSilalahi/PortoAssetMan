<?php

namespace App\Http\Controllers;

use App\Http\Requests\Asset\StoreAssetRequest;
use App\Http\Requests\Asset\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetPhoto;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $query = Asset::query();

        // Staff only sees their own wilayah
        if (Auth::user()->isStaff()) {
            $query->where('wilayah_id', Auth::user()->wilayah_id);
        }

        // Search
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('asset_code', 'like', '%' . $request->search . '%')
                    ->orWhere('asset_name', 'like', '%' . $request->search . '%')
                    ->orWhere('address', 'like', '%' . $request->search . '%');
            });
        }

        // Filter wilayah (Admin only)
        if (
            Auth::user()->hasGlobalAccess() &&
            $request->filled('wilayah')
        ) {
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
        $wilayah = Wilayah::query()
            ->when(Auth::user()->isStaff(), fn($query) => $query->whereKey(Auth::user()->wilayah_id))
            ->get();
        $categories = AssetCategory::all();

        return view(
            'asset.create',
            compact('wilayah', 'categories')
        );
    }

    public function store(StoreAssetRequest $request)
    {
        $data = $request->validated();

        if (Auth::user()->isStaff()) {
            $data['wilayah_id'] = Auth::user()->wilayah_id;
        }

        // ── Auto-generate asset code if blank ─────────────────────────────
        if (empty($data['asset_code'])) {
            $category = AssetCategory::findOrFail($data['asset_cat_id']);
            $prefix = preg_replace('/\s+/', '', $category->name); // strip spaces
            $lastIndex = Asset::where('asset_code', 'like', $prefix . '#%')
                ->orderByDesc('id')
                ->pluck('asset_code')
                ->map(fn($code) => (int) ltrim(substr($code, strlen($prefix) + 1), '0'))
                ->max() ?? 0;

            $data['asset_code'] = $prefix . '#' . ($lastIndex + 1);
        }

        DB::transaction(function () use ($request, $data) {

            $asset = Asset::create($data);

            if ($request->hasFile('photos')) {

                foreach ($request->file('photos') as $index => $file) {

                    try {
                        $path = Storage::disk('s3')->putFile(
                            'assets/photos/' . $asset->id,
                            $file,
                            // 'public'
                        );

                        if (!$path) {
                            Log::error('S3 upload returned empty path', [
                                'asset_id' => $asset->id,
                                'file' => $file->getClientOriginalName(),
                            ]);
                            continue;
                        }

                        AssetPhoto::create([
                            'asset_id' => $asset->id,
                            'file_path' => $path,
                            'original_name' => $file->getClientOriginalName(),
                            'mime_type' => $file->getMimeType(),
                            'file_size' => $file->getSize(),
                            'is_primary' => $index === 0,
                        ]);

                    } catch (\Throwable $e) {
                        $previous = $e->getPrevious();

                        Log::error('S3 photo upload failed: ' . $e->getMessage(), [
                            'asset_id' => $asset->id,
                            'file' => $file->getClientOriginalName(),
                            'trace' => $e->getTraceAsString(),
                            'previous' => $previous ? $previous->getMessage() : null,
                            'aws_code' => $previous instanceof \Aws\Exception\AwsException ? $previous->getAwsErrorCode() : null,
                        ]);
                    }
                }
            }
        });

        return redirect()
            ->route('asset.index')
            ->with('success', 'Asset created successfully.');
    }

    public function show(Asset $asset)
    {
        $this->authorizeAsset($asset);

        $asset->load([
            'photos',
            'rentals' => fn($query) => $query->with([
                'tenantWithTrashed',
                'payments' => fn($q) => $q->orderBy('due_date'),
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

        return view('asset.show', compact(
            'asset',
            'currentRental',
            'rentalHistory'
        ));
    }

    public function edit(Asset $asset)
    {
        // Staff can only edit assets in their own wilayah.
        if (Auth::user()->isStaff()) {
            abort_unless(
                (int) $asset->wilayah_id === (int) Auth::user()->wilayah_id,
                403
            );
        }

        $wilayah = Wilayah::query()
            ->when(
                Auth::user()->isStaff(),
                fn($query) => $query->whereKey(Auth::user()->wilayah_id)
            )
            ->get();

        $categories = AssetCategory::all();

        $asset->load('photos');

        return view('asset.edit', compact(
            'asset',
            'wilayah',
            'categories'
        ));
    }

    public function update(UpdateAssetRequest $request, Asset $asset)
    {
        if (Auth::user()->isStaff()) {
            abort_unless(
                (int) $asset->wilayah_id === (int) Auth::user()->wilayah_id,
                403
            );
        }

        $data = $request->validated();

        // Never trust a submitted wilayah ID for staff.
        if (Auth::user()->isStaff()) {
            $data['wilayah_id'] = Auth::user()->wilayah_id;
        }

        // Photos are handled separately from the asset fields.
        $photos = $request->file('photos', []);
        unset($data['photos']);

        try {
            DB::transaction(function () use ($asset, $data, $photos) {
                $asset->update($data);

                foreach ($photos as $file) {
                    $path = Storage::disk('s3')->putFile(
                        'assets/photos/' . $asset->id,
                        $file
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'S3 returned an empty path for ' .
                            $file->getClientOriginalName()
                        );
                    }

                    $isFirstPhoto = !$asset->photos()
                        ->where('is_primary', true)
                        ->exists();

                    $asset->photos()->create([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                        'is_primary' => $isFirstPhoto,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Log::error('Asset update or photo upload failed', [
                'asset_id' => $asset->id,
                'message' => $e->getMessage(),
                'previous' => $e->getPrevious()?->getMessage(),
                'aws_code' => $e instanceof \Aws\Exception\AwsException
                    ? $e->getAwsErrorCode()
                    : null,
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

    private function authorizeAsset(Asset $asset)
    {
        if (
            Auth::user()->isStaff() &&
            $asset->wilayah_id != Auth::user()->wilayah_id
        ) {
            abort(403);
        }
    }
}
