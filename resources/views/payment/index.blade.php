@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-6 py-6">
        <x-page-header title="Payment Management" description="Track invoices and payments for rental contracts.">
            <a href="{{ route('rental.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                Back to Rentals
            </a>
        </x-page-header>

        <div class="bg-white rounded-lg shadow p-4 mb-5">
            <form method="GET">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search invoice or tenant..."
                    class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200">
            </form>
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full">
                <thead class="bg-gray-100">
                <tr>
                    <th class="px-5 py-3 text-left">Invoice</th>
                    <th class="px-5 py-3 text-left">Tenant</th>
                    <th class="px-5 py-3 text-left">Asset</th>
                    <th class="px-5 py-3 text-left">Amount</th>
                    <th class="px-5 py-3 text-left">Status</th>
                    <th class="px-5 py-3 text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse($payments as $payment)
                    <tr class="border-t hover:bg-gray-50">
                        <td class="px-5 py-3">{{ $payment->invoice_number }}</td>
                        <td class="px-5 py-3">{{ $payment->rental?->tenant?->name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $payment->rental?->asset?->asset_name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ number_format($payment->invoice_amount, 2) }}</td>
                        <td class="px-5 py-3">{{ $payment->status }}</td>
                        <td class="px-5 py-3 text-center">
                            <a href="{{ route('payment.show', $payment) }}" class="bg-sky-500 hover:bg-sky-600 text-white px-3 py-1 rounded">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-gray-500">No payments found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $payments->links() }}
        </div>
    </div>
@endsection
