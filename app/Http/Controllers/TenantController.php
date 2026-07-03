<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\StoreTenantRequest;
use App\Http\Requests\Tenant\UpdateTenantRequest;
use App\Models\Asset;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $query = Tenant::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('tenant_code', 'like', '%' . $request->search . '%')
                    ->orWhere('name', 'like', '%' . $request->search . '%')
                    ->orWhere('nik', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        $tenants = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tenant.index', compact('tenants'));
    }

    public function create()
    {
        $assets = Asset::where('status', 'Available')
            ->orderBy('asset_name')
            ->get();

        $tenants = Tenant::orderBy('name')->get();

        $tenantCode = Tenant::generateCode();
        $contract = Rental::generateContractNumber();

        return view(
            'tenant.create',
            compact(
                'assets',
                'tenants',
                'tenantCode',
                'contract'
            )
        );
    }

    public function store(StoreTenantRequest $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Prevent Double Rental
        |--------------------------------------------------------------------------
        */

        $occupied = Rental::where('asset_id', $request->asset_id)
            ->where('status', 'Active')
            ->exists();

        if ($occupied) {
            return back()
                ->withInput()
                ->withErrors([
                    'asset_id' => 'This asset is already occupied.'
                ]);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($validated) {

            /*
            |--------------------------------------------------------------------------
            | Create Tenant
            |--------------------------------------------------------------------------
            */

            $tenantData = Arr::only($validated, [
                'tenant_code',
                'name',
                'nik',
                'phone',
                'email',
                'address',
                'npwp',
                'emergency_contact',
                'notes',
            ]);

            $tenantData['tenant_code'] = Tenant::generateCode();

            $tenant = Tenant::create($tenantData);

            /*
            |--------------------------------------------------------------------------
            | Create Rental
            |--------------------------------------------------------------------------
            */

            $rentalData = Arr::only($validated, [
                'asset_id',
                'billing_cycle',
                'start_date',
                'end_date',
                'price',
                'deposit',
            ]);

            $rentalData['tenant_id'] = $tenant->id;
            $rentalData['contract_number'] = Rental::generateContractNumber();
            $rentalData['status'] = 'Active';

            $rental = Rental::create($rentalData);

            /*
            |--------------------------------------------------------------------------
            | Create First Payment (Invoice)
            |--------------------------------------------------------------------------
            */

            Payment::create([
                'rental_id' => $rental->id,
                'invoice_number' => Payment::generateInvoiceNumber(),

                'due_date' => $rental->start_date,

                'invoice_amount' => $rental->price,
                'paid_amount' => 0,
                'penalty' => 0,
                'remaining_amount' => $rental->price,

                'payment_date' => null,
                'payment_method' => null,
                'payment_proof' => null,

                'status' => 'Unpaid',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Update Asset Status
            |--------------------------------------------------------------------------
            */

            Asset::whereKey($rental->asset_id)->update([
                'status' => 'Occupied',
            ]);
        });

        return redirect()
            ->route('tenant.index')
            ->with('success', 'Tenant, Rental Agreement and First Invoice created successfully.');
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