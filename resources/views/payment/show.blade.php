@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-6 py-6">
        <x-page-header title="Payment Details" description="Review invoice and payment history.">
            <a href="{{ route('payment.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                Back to Payments
            </a>
        </x-page-header>

        <div class="bg-white rounded-lg shadow p-6 space-y-4">
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Invoice Number</p>
                    <p class="font-semibold">{{ $payment->invoice_number }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Status</p>
                    <p class="font-semibold">{{ $payment->status }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Tenant</p>
                    <p class="font-semibold">{{ $payment->rental?->tenant?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Asset</p>
                    <p class="font-semibold">{{ $payment->rental?->asset?->asset_name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Invoice Amount</p>
                    <p class="font-semibold">{{ idr($payment->invoice_amount) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Paid Amount</p>
                    <p class="font-semibold">{{ idr($payment->paid_amount) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Penalty</p>
                    <p class="font-semibold">{{ idr($payment->penalty) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Total Payment</p>
                    <p class="font-semibold">{{ idr($payment->total_payment) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Remaining Amount</p>
                    <p class="font-semibold">{{ idr($payment->remaining_amount) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Due Date</p>
                    <p class="font-semibold">{{ $payment->due_date?->format('Y-m-d') }}</p>
                </div>
            </div>

            <form action="{{ route('payment.update', $payment) }}" method="POST" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Paid Amount</label>
                        <input type="number" step="0.01" min="0" max="{{ $payment->invoice_amount }}" name="paid_amount" value="{{ old('paid_amount', $payment->paid_amount) }}" class="mt-1 w-full border rounded-lg px-3 py-2">
                        <p class="mt-1 text-xs text-gray-500">Enter the cumulative rental amount paid. Any penalty is added separately to Total Payment.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Payment Date</label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', $payment->payment_date?->format('Y-m-d')) }}" class="mt-1 w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Payment Method</label>
                        <select name="payment_method" class="mt-1 w-full border rounded-lg px-3 py-2">
                            <option value="">Select method</option>
                            @foreach(['Cash', 'Transfer', 'QRIS', 'Virtual Account'] as $method)
                                <option value="{{ $method }}" {{ old('payment_method', $payment->payment_method) === $method ? 'selected' : '' }}>{{ $method }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @error('paid_amount')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                @error('payment_date')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                <div class="flex justify-end">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">Save Payment</button>
                </div>
            </form>
        </div>
    </div>
@endsection
