<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\StoreTenantRequest;
use App\Models\Asset;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class RentalController extends Controller
{
    public function index(Request $request)
    {
        $query = Rental::query()
            ->visibleTo($request->user())
            ->with(['tenant', 'asset']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('contract_number', 'like', '%'.$request->search.'%')
                    ->orWhereHas('tenant', function ($tenantQuery) use ($request) {
                        $tenantQuery->where('name', 'like', '%'.$request->search.'%');
                    })
                    ->orWhereHas('asset', function ($assetQuery) use ($request) {
                        $assetQuery->where('asset_name', 'like', '%'.$request->search.'%');
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $rentals = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('rental.index', compact('rentals'));
    }

    public function create(Request $request)
    {
        $user = $request->user();

        $assets = Asset::where('status', 'Available')
            ->when($user->isStaff(), fn ($query) => $query->where('wilayah_id', $user->wilayah_id))
            ->orderBy('asset_name')
            ->get();

        $tenants = Tenant::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get();

        $tenantCode = Tenant::generateCode();
        $contract = Rental::previewContractNumber();

        return view(
            'rental.create',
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
        $user = $request->user();
        $asset = Asset::query()
            ->when($user->isStaff(), fn ($query) => $query->where('wilayah_id', $user->wilayah_id))
            ->findOrFail($request->asset_id);

        if ($asset->status !== 'Available') {
            return back()
                ->withInput()
                ->withErrors(['asset_id' => 'This asset is not available for rental.']);
        }

        $occupied = Rental::where('asset_id', $request->asset_id)
            ->where('status', 'Active')
            ->where('end_date', '>=', Carbon::today())
            ->exists();

        if ($occupied) {
            return back()
                ->withInput()
                ->withErrors([
                    'asset_id' => 'This asset is already occupied.',
                ]);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($asset, $request, $user, $validated) {
            if ($validated['use_existing_tenant']) {
                $tenant = Tenant::query()
                    ->visibleTo($user)
                    ->findOrFail($validated['existing_tenant_id']);
            } else {
                $tenantData = Arr::only($validated, [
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
            }

            $rentalData = Arr::only($validated, [
                'asset_id',
                'billing_cycle',
                'start_date',
                'end_date',
                'price',
                'deposit',
            ]);

            $rentalData['tenant_id'] = $tenant->id;
            $rentalData['tenant_name_snapshot'] = $tenant->name;
            $rentalData['asset_name_snapshot'] = $asset->asset_name;
            $rentalData['contract_number'] = Rental::generateContractNumber();
            $rentalData['deposit'] = $rentalData['deposit'] ?? 0;

            $isPast = Carbon::parse($rentalData['end_date'])->lt(Carbon::today());
            $rentalData['status'] = $isPast ? 'Finished' : 'Active';

            $rental = Rental::create($rentalData);

            $dueDate = Carbon::parse($rental->end_date);

            $penalty = 0;
            $invoiceAmount = $rental->price + $penalty;
            $paidAmount = 0;
            $paymentDate = null;
            $paymentMethod = null;
            $paymentProof = null;

            if ($validated['receive_payment']) {
                $paidAmount = $validated['paid_amount'];

                if ($paidAmount > 0) {
                    $paymentDate = $validated['payment_date'];
                    $paymentMethod = $validated['payment_method'];

                    if ($request->hasFile('payment_proof')) {
                        $paymentProof = $request
                            ->file('payment_proof')
                            ->store('payment-proof', 'public');
                    }
                }
            }

            $remainingAmount = max($invoiceAmount - $paidAmount, 0);

            if ($paidAmount === 0) {
                $status = 'Unpaid';
            } elseif ($paidAmount < $invoiceAmount) {
                $status = 'Partial';
            } else {
                $status = 'Paid';
            }

            Payment::create([
                'rental_id' => $rental->id,
                'invoice_number' => Payment::generateInvoiceNumber(),
                'due_date' => $dueDate,
                'payment_date' => $paymentDate,
                'invoice_amount' => $invoiceAmount,
                'paid_amount' => $paidAmount,
                'penalty' => $penalty,
                'total_payment' => $paidAmount + $penalty,
                'remaining_amount' => $remainingAmount,
                'payment_method' => $paymentMethod,
                'payment_proof' => $paymentProof,
                'status' => $status,
            ]);

            if ($rentalData['status'] === 'Active') {
                Asset::whereKey($asset->id)
                    ->update([
                        'status' => 'Occupied',
                    ]);
            }
        });

        return redirect()
            ->route('rental.index')
            ->with('success', 'Rental contract created successfully.');
    }

    public function show(Rental $rental)
    {
        $this->ensureAccessible($rental);

        $rental->load(['tenant', 'asset.category', 'payments']);

        return view('rental.show', compact('rental'));
    }

    public function edit(Rental $rental)
    {
        $this->ensureAccessible($rental);

        return redirect()->route('rental.show', $rental);
    }

    public function update(Request $request, Rental $rental)
    {
        $this->ensureAccessible($rental);

        return redirect()->route('rental.show', $rental);
    }

    public function destroy(Rental $rental)
    {
        $this->ensureAccessible($rental);

        if ($rental->status === 'Active') {
            $rental->update(['status' => 'Cancelled']);

            if ($rental->asset) {
                $rental->asset->update(['status' => 'Available']);
            }
        }

        return redirect()
            ->route('rental.index')
            ->with('success', 'Rental contract cancelled successfully.');
    }

    private function ensureAccessible(Rental $rental): void
    {
        $user = request()->user();

        if ($user->isStaff() && $rental->asset?->wilayah_id !== $user->wilayah_id) {
            abort(403);
        }
    }
}
