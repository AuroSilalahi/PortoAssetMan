@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-6 py-6">

        <x-page-header title="Tenant Details" description="See the tenant profile, rentals, and payment history in one place.">
            <div class="flex gap-2">
                <a href="{{ route('tenant.index') }}"
                    class="bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg">
                    Back to List
                </a>

                <a href="{{ route('rental.create') }}"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                    + New Rental
                </a>
            </div>
        </x-page-header>

        <div class="grid gap-6 lg:grid-cols-3">

            <div class="bg-white rounded-xl shadow p-6 lg:col-span-1">
                <h2 class="text-lg font-semibold text-gray-800">Tenant Profile</h2>

                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500">Code</dt>
                        <dd class="font-semibold text-gray-900">{{ $tenant->tenant_code }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Name</dt>
                        <dd class="font-semibold text-gray-900">{{ $tenant->name }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Phone</dt>
                        <dd class="text-gray-700">{{ $tenant->phone ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Email</dt>
                        <dd class="text-gray-700">{{ $tenant->email ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Address</dt>
                        <dd class="text-gray-700">{{ $tenant->address ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">NPWP</dt>
                        <dd class="text-gray-700">{{ $tenant->npwp ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Emergency Contact</dt>
                        <dd class="text-gray-700">{{ $tenant->emergency_contact ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Notes</dt>
                        <dd class="text-gray-700">{{ $tenant->notes ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white rounded-xl shadow p-6 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-800">Rental & Payment History</h2>
                    <span class="text-sm text-gray-500">{{ $tenant->rentals->count() }} rental(s)</span>
                </div>

                @forelse($tenant->rentals as $rental)
                    @php
                        $assetName = $rental->assetWithTrashed?->asset_name
                            ?? $rental->asset_name_snapshot
                            ?? 'Unknown Asset';
                        $isDeletedAsset = (bool) $rental->assetWithTrashed?->deleted_at;

                        $paidCount    = $rental->payments->where('status', 'Paid')->count();
                        $overdueCount = $rental->payments->where('status', 'Overdue')->count();
                        $unpaidCount  = $rental->payments->whereIn('status', ['Unpaid', 'Partial'])->count();
                        $totalPayments = $rental->payments->count();
                    @endphp
                    <div class="mt-5 rounded-lg border border-gray-200 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $rental->contract_number }}</p>
                                <p class="text-sm text-gray-600">
                                    Asset: {{ $assetName }}
                                    @if($isDeletedAsset)
                                        <span class="ml-1 text-xs text-gray-400">(deleted)</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                                    {{ $rental->status }}
                                </span>
                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                                    {{ $rental->billing_cycle }}
                                </span>

                                @if($totalPayments > 0)
                                    @if($overdueCount > 0)
                                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                            ⚠ {{ $overdueCount }} Overdue
                                        </span>
                                    @elseif($unpaidCount > 0 && $paidCount === 0)
                                        <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700">
                                            ○ Unpaid
                                        </span>
                                    @elseif($paidCount === $totalPayments)
                                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                            ✓ Paid on Time
                                        </span>
                                    @else
                                        <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700">
                                            ~ Partial
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 grid gap-3 md:grid-cols-3 text-sm text-gray-700">
                            <div>
                                <p class="text-gray-500">Start Date</p>
                                <p class="font-medium">
                                    {{ $rental->start_date ? 
                                        (is_string($rental->start_date) ? $rental->start_date : $rental->start_date->format('Y-m-d')) : '-' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-500">End Date</p>
                                <p class="font-medium">
                                    {{ $rental->end_date ? 
                                        (is_string($rental->end_date) ? $rental->end_date : $rental->end_date->format('Y-m-d')) : '-' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-500">Price / Deposit</p>
                                <p class="font-medium">
                                    {{ idr($rental->price) }} / {{ idr($rental->deposit) }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-5">
                            <div class="flex items-center justify-between">
                                <h3 class="font-medium text-gray-800">Payments</h3>
                                <a href="{{ route('payment.index') }}"
                                    class="text-sm text-blue-600 hover:underline">
                                    View all payments
                                </a>
                            </div>

                            @forelse($rental->payments as $payment)
                                <div class="mt-3 rounded-lg border border-gray-200 p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="font-medium text-gray-900">{{ $payment->invoice_number }}</p>
                                            <p class="text-sm text-gray-600">
                                                Due: {{ $payment->due_date ? 
                                                    (is_string($payment->due_date) ? $payment->due_date : $payment->due_date->format('Y-m-d')) : '-' }}
                                            </p>
                                        </div>

                                        <span class="rounded-full px-3 py-1 text-xs font-semibold
                                            {{ $payment->status === 'Overdue' ? 'bg-red-100 text-red-700' : ($payment->status === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700') }}">
                                            {{ $payment->status }}
                                        </span>
                                    </div>

                                    <div class="mt-3 grid gap-3 md:grid-cols-5 text-sm text-gray-700">
                                        <div>
                                            <p class="text-gray-500">Invoice</p>
                                            <p class="font-medium">{{ idr($payment->invoice_amount) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-gray-500">Paid</p>
                                            <p class="font-medium">{{ idr($payment->paid_amount) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-gray-500">Penalty</p>
                                            <p class="font-medium">{{ idr($payment->penalty) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-gray-500">Total Payment</p>
                                            <p class="font-medium">{{ idr($payment->total_payment) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-gray-500">Remaining</p>
                                            <p class="font-medium">{{ idr($payment->remaining_amount) }}</p>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="mt-3 rounded-lg border border-dashed border-gray-300 p-4 text-sm text-gray-500">
                                    No payment records for this rental yet.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <div class="mt-5 rounded-lg border border-dashed border-gray-300 p-6 text-center text-gray-500">
                        No rental records found for this tenant yet.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
