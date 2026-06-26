<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use Illuminate\Http\Request;

class AssetCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetCategory::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $categories = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('asset-category.index', compact('categories'));
    }

    public function create()
    {
        return view('asset-category.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:r_asset_catg,name',
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        AssetCategory::create($request->all());

        return redirect()
            ->route('asset-category.index')
            ->with('success', 'Asset category created successfully.');
    }

    public function edit(AssetCategory $assetCategory)
    {
        return view('asset-category.edit', compact('assetCategory'));
    }

    public function update(Request $request, AssetCategory $assetCategory)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:r_asset_catg,name,' . $assetCategory->id,
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $assetCategory->update($request->all());

        return redirect()
            ->route('asset-category.index')
            ->with('success', 'Asset category updated successfully.');
    }

    public function destroy(AssetCategory $assetCategory)
    {
        if ($assetCategory->assets()->exists()) {
            return back()->with(
                'error',
                'Category cannot be deleted because it is used by assets.'
            );
        }

        $assetCategory->delete();

        return redirect()
            ->route('asset-category.index')
            ->with('success', 'Asset category deleted successfully.');
    }
}