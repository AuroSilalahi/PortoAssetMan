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
        $query = Tenant::query()->visibleTo($request->user());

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
        $this->ensureAccessible($tenant);

        $tenant->load([
            'rentals' => fn ($query) => $query
                ->visibleTo(request()->user())
                ->with([
                    'assetWithTrashed',
                    'payments' => fn ($q) => $q->orderBy('due_date'),
                ])
                ->orderByDesc('start_date'),
        ]);

        return view('tenant.show', compact('tenant'));
    }

    public function edit(Tenant $tenant)
    {
        $this->ensureAccessible($tenant);

        $assets = Asset::query()
            ->when(request()->user()->isStaff(), fn ($query) => $query->where('wilayah_id', request()->user()->wilayah_id))
            ->orderBy('asset_name')
            ->get();

        return view('tenant.edit', compact('tenant', 'assets'));
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant)
    {
        $this->ensureAccessible($tenant);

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
        $this->ensureAccessible($tenant);

        $hasActiveRental = $tenant->rentals()->where('status', 'Active')->exists();

        if ($hasActiveRental) {
            return redirect()
                ->route('tenant.show', $tenant)
                ->withErrors(['delete' => 'This tenant cannot be deleted because they have an active rental contract.']);
        }

        $tenant->delete();

        return redirect()
            ->route('tenant.index')
            ->with('success', 'Tenant deleted successfully.');
    }

    private function ensureAccessible(Tenant $tenant): void
    {
        $user = request()->user();

        if ($user->isStaff() && ! Tenant::query()->visibleTo($user)->whereKey($tenant->id)->exists()) {
            abort(403);
        }
    }
}
