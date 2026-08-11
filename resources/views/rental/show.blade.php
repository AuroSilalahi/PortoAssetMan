@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-6 py-6">
        <x-page-header title="Rental Details" description="Inspect contract and payment status.">
            <a href="{{ route('rental.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                Back to Rentals
            </a>
        </x-page-header>

        <div class="bg-white rounded-lg shadow p-6 space-y-4">
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Contract Number</p>
                    <p class="font-semibold">{{ $rental->contract_number }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Status</p>
                    <p class="font-semibold">{{ $rental->status }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Tenant</p>
                    <p class="font-semibold">{{ $rental->tenant?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Asset</p>
                    <p class="font-semibold">{{ $rental->asset?->asset_name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Price</p>
                    <p class="font-semibold">{{ number_format($rental->price, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Deposit</p>
                    <p class="font-semibold">{{ number_format($rental->deposit, 2) }}</p>
                </div>
            </div>

            <div class="border-t pt-4">
                <h3 class="font-semibold mb-3">Payments</h3>
                @forelse($rental->payments as $payment)
                    <div class="border rounded-lg p-3 mb-2">
                        <div class="flex justify-between">
                            <span>{{ $payment->invoice_number }}</span>
                            <span class="font-semibold">{{ $payment->status }}</span>
                        </div>
                        <div class="text-sm text-gray-500 mt-1">Invoice: {{ number_format($payment->invoice_amount, 2) }} | Paid: {{ number_format($payment->paid_amount, 2) }}</div>
                    </div>
                @empty
                    <p class="text-gray-500">No payment records yet.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
