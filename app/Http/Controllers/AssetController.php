<?php

namespace App\Http\Controllers;

use App\Http\Requests\Asset\StoreAssetRequest;
use App\Http\Requests\Asset\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AssetPhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $query = Asset::query();

        // Staff only sees their own wilayah
        if (Auth::user()->role === User::ROLE_STAFF) {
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
            Auth::user()->role === User::ROLE_ADMIN &&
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
        $wilayah = Wilayah::all();
        $categories = AssetCategory::all();

        return view(
            'asset.create',
            compact('wilayah', 'categories')
        );
    }

    public function store(StoreAssetRequest $request)
    {
        $data = $request->validated();

        if (Auth::user()->role === User::ROLE_STAFF) {
            $data['wilayah_id'] = Auth::user()->wilayah_id;
        }

        DB::transaction(function () use ($request, $data) {

            $asset = Asset::create($data);

            if ($request->hasFile('photo')) {

                $file = $request->file('photo');

                $path = $file->store(
                    'assets/photos/' . $asset->id,
                    's3'
                );

                AssetPhoto::create([
                    'asset_id' => $asset->id,
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'is_primary' => true,
                ]);
            }
        });

        return redirect()
            ->route('asset.index')
            ->with('success', 'Asset created successfully.');
    }

    public function show(Asset $asset)
    {
        $this->authorizeAsset($asset);
        $asset->load('photos');


        return view('asset.show', compact('asset'));
    }

    public function edit(Asset $asset)
    {
        $this->authorizeAsset($asset);

        $wilayah = Wilayah::all();
        $categories = AssetCategory::all();

        return view('asset.edit', compact('asset', 'wilayah', 'categories'));
    }

    public function update(UpdateAssetRequest $request, Asset $asset)
    {
        $this->authorizeAsset($asset);

        $data = $request->validated();

        if (Auth::user()->role === User::ROLE_STAFF) {
            $data['wilayah_id'] = Auth::user()->wilayah_id;
        }

        $asset->update($data);

        return redirect()
            ->route('asset.index')
            ->with('success', 'Asset updated successfully.');
    }

    public function destroy(Asset $asset)
    {
        $this->authorizeAsset($asset);

        $asset->delete();

        return redirect()
            ->route('asset.index')
            ->with('success', 'Asset deleted successfully.');
    }

    private function authorizeAsset(Asset $asset)
    {
        if (
            Auth::user()->role === User::ROLE_STAFF &&
            $asset->wilayah_id != Auth::user()->wilayah_id
        ) {
            abort(403);
        }
    }
}
