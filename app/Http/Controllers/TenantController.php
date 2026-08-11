<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\UpdateTenantRequest;
use App\Models\Asset;
use App\Models\Tenant;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $query = Tenant::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('tenant_code', 'like', '%'.$request->search.'%')
                    ->orWhere('name', 'like', '%'.$request->search.'%')
                    ->orWhere('nik', 'like', '%'.$request->search.'%')
                    ->orWhere('phone', 'like', '%'.$request->search.'%');
            });
        }

        $tenants = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tenant.index', compact('tenants'));
    }

    public function show(Tenant $tenant)
    {
        $tenant->load('rentals.asset');

        return view('tenant.show', compact('tenant'));
    }

    public function edit(Tenant $tenant)
    {
        $assets = Asset::orderBy('asset_name')->get();

        return view('tenant.edit', compact('tenant', 'assets'));
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant)
    {
        $tenant->update([
            'tenant_code' => $request->tenant_code,
            'name' => $request->name,
            'nik' => $request->nik,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'npwp' => $request->npwp,
            'emergency_contact' => $request->emergency_contact,
            'notes' => $request->notes,
        ]);

        return redirect()
            ->route('tenant.index')
            ->with('success', 'Tenant updated successfully.');
    }

    public function destroy(Tenant $tenant)
    {
        $tenant->delete();

        return redirect()
            ->route('tenant.index')
            ->with('success', 'Tenant deleted successfully.');
    }
}
