<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\StoreTenantRequest;
use App\Models\Asset;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Rental;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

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

        $validated = $request->validated();

        $request->validate([
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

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

        $today = Carbon::today();
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->startOfDay();

        if ($endDate->lt($today)) {
            $contractStatus = 'Finished';
        } elseif ($startDate->gt($today)) {
            $contractStatus = 'Pending';
        } else {
            $contractStatus = 'Active';
        }

        $storedProof = null;

        try {
            DB::transaction(function () use ($request, $user, $validated, $existingTenant, $today, $contractStatus, &$storedProof) {
                $asset = Asset::query()
                    ->when($user->isStaff(), fn ($query) => $query->where('wilayah_id', $user->wilayah_id))
                    ->lockForUpdate()
                    ->findOrFail($validated['asset_id']);

                if ($asset->status !== 'Available') {
                    throw ValidationException::withMessages([
                        'asset_id' => 'This asset is not available for rental.',
                    ]);
                }

                $taken = Rental::where('asset_id', $asset->id)
                    ->whereIn('status', ['Active', 'Pending'])
                    ->where('end_date', '>=', $today)
                    ->exists();

                if ($taken) {
                    throw ValidationException::withMessages([
                        'asset_id' => 'This asset is already occupied or reserved.',
                    ]);
                }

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
                $rentalData['status'] = $contractStatus;

                $rental = Rental::create($rentalData);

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

                $payment->setRelation('rental', $rental);
                $payment->refreshOverdueStatus();

                $amount = (float) ($validated['paid_amount'] ?? 0);

                if (! empty($validated['receive_payment']) && $amount > 0) {
                    if ($request->hasFile('payment_proof')) {
                        try {
                            $storedProof = PaymentTransaction::storeProof(
                                $payment->id,
                                $request->file('payment_proof')
                            );
                        } catch (\Throwable $e) {
                            Log::error('Payment proof upload failed while creating a rental', [
                                'message' => $e->getMessage(),
                                'exception' => $e,
                            ]);

                            throw ValidationException::withMessages([
                                'payment_proof' => 'The proof could not be uploaded, so the contract was not saved. Please try again.',
                            ]);
                        }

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

                if ($contractStatus === 'Active') {
                    Asset::whereKey($asset->id)->update(['status' => 'Occupied']);
                } elseif ($contractStatus === 'Pending') {
                    Asset::whereKey($asset->id)->update(['status' => 'Reserved']);
                }
            });
        } catch (\Throwable $e) {
            PaymentTransaction::discardProof($storedProof);

            throw $e;
        }

        $message = 'Rental contract created successfully.';

        if ($contractStatus === 'Pending') {
            $holdDays = Rental::holdDaysFor($validated['billing_cycle']);

            $message .= ' It stays Pending and the asset is Reserved until '
                .$startDate->format('d M Y')
                .'. If no payment arrives within '.$holdDays.' '.($holdDays === 1 ? 'day' : 'days')
                .' after that date, the booking is released automatically.';
        }

        return redirect()
            ->route('rental.index')
            ->with('success', $message);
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

        if (! in_array($rental->status, ['Pending', 'Active'], true)) {
            return redirect()
                ->route('rental.show', $rental)
                ->with('error', 'Only Pending or Active contracts can be cancelled. This contract is '.$rental->status.'.');
        }

        $rental->cancelContract();

        return redirect()
            ->route('rental.index')
            ->with('success', 'Rental contract cancelled successfully. Money already received stays recorded.');
    }

    private function ensureAccessible(Rental $rental): void
    {
        $user = request()->user();

        if ($user->isStaff() && $rental->asset?->wilayah_id !== $user->wilayah_id) {
            abort(403);
        }
    }
}
