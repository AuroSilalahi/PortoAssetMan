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
use Illuminate\Support\Facades\Storage;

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

        // Resolve an existing tenant up front (this also enforces regional visibility)
        // so a renewal can be checked for unpaid balances before anything is written.
        $existingTenant = null;

        if ($validated['use_existing_tenant']) {
            $existingTenant = Tenant::query()
                ->visibleTo($user)
                ->findOrFail($validated['existing_tenant_id']);

            if (Payment::BLOCK_NEW_RENTAL_WITH_ARREARS) {
                $arrears = Payment::outstandingForTenant($existingTenant->id);

                if ($arrears->isNotEmpty()) {
                    $total = (float) $arrears->sum('remaining_amount');

                    return back()
                        ->withInput()
                        ->withErrors([
                            'existing_tenant_id' => sprintf(
                                'This tenant still owes Rp %s on %d unpaid %s (including penalties). '
                                .'Record that payment first, then create the new contract.',
                                number_format($total, 0, ',', '.'),
                                $arrears->count(),
                                $arrears->count() === 1 ? 'invoice' : 'invoices'
                            ),
                        ]);
                }
            }
        }

        $storedProof = null;

        try {
            DB::transaction(function () use ($asset, $request, $user, $validated, $existingTenant, &$storedProof) {
                $tenant = $existingTenant ?? Tenant::create(
                    Arr::only($validated, [
                        'name',
                        'nik',
                        'phone',
                        'email',
                        'address',
                        'npwp',
                        'emergency_contact',
                        'notes',
                    ]) + ['tenant_code' => Tenant::generateCode()]
                );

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

                // One invoice per contract. The penalty-free period runs from the rental
                // start date (the billing date), so due_date is the last free day.
                $lastFreeDay = Carbon::parse($rental->start_date)
                    ->addDays(Payment::graceDaysFor($rental->billing_cycle));

                $payment = Payment::create([
                    'rental_id' => $rental->id,
                    'invoice_number' => Payment::generateInvoiceNumber(),
                    'due_date' => $lastFreeDay,
                    'invoice_amount' => $rental->price,
                    'paid_amount' => 0,
                    'penalty' => 0,
                    'total_payment' => $rental->price,
                    'remaining_amount' => $rental->price,
                    'status' => 'Unpaid',
                ]);

                // A contract entered after the fact may already be late.
                $payment->setRelation('rental', $rental);
                $payment->refreshOverdueStatus();

                $amount = (float) ($validated['paid_amount'] ?? 0);

                if (! empty($validated['receive_payment']) && $amount > 0) {
                    if ($request->hasFile('payment_proof')) {
                        $storedProof = $request
                            ->file('payment_proof')
                            ->store('payment-proof', 'public');

                        $payment->update(['payment_proof' => $storedProof]);
                    }

                    $payment->recordPayment(
                        $amount,
                        Carbon::parse($validated['payment_date'] ?? Carbon::today()),
                        $validated['payment_method'] ?? null,
                        $storedProof,
                        $user->id,
                        'Initial payment',
                        'paid_amount',
                        'payment_date',
                    );
                }

                if ($rentalData['status'] === 'Active') {
                    Asset::whereKey($asset->id)
                        ->update([
                            'status' => 'Occupied',
                        ]);
                }
            });
        } catch (\Throwable $e) {
            // The database work is rolled back; do not leave an orphaned proof file behind.
            if ($storedProof) {
                Storage::disk('public')->delete($storedProof);
            }

            throw $e;
        }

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