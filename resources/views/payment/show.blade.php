@extends('layouts.app')

@section('content')
    @php
        $rental = $payment->rental;
        $rp = fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');

        $badge = match ($payment->status) {
            'Paid' => 'bg-green-100 text-green-700',
            'Overdue' => 'bg-red-100 text-red-700',
            'Partial' => 'bg-yellow-100 text-yellow-700',
            'Cancelled' => 'bg-gray-200 text-gray-600',
            default => 'bg-slate-100 text-slate-700',
        };

        $tenantName = $rental?->tenant?->name ?? $rental?->tenant_name_snapshot ?? '-';
        $assetName = $rental?->asset?->asset_name ?? $rental?->asset_name_snapshot ?? '-';
        $today = now()->toDateString();
    @endphp

    <div class="container mx-auto px-6 py-6">

        <x-page-header
            title="Invoice {{ $payment->invoice_number }}"
            description="Payment status, penalty and payment history."
        >
            <a href="{{ route('payment.index') }}"
                class="bg-gray-200 hover:bg-gray-300 text-slate-700 px-4 py-2 rounded-lg">
                Back to Payments
            </a>
        </x-page-header>

        @if (session('success'))
            <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid gap-6 md:grid-cols-2">

            {{-- Invoice details --}}
            <div class="bg-white shadow rounded-xl p-6">
                <div class="flex items-start justify-between mb-4">
                    <h2 class="text-xl font-semibold text-slate-900">Invoice Details</h2>
                    <span class="inline-block text-xs font-medium px-3 py-1 rounded-full {{ $badge }}">
                        {{ $payment->status }}
                    </span>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Contract</dt>
                        <dd class="text-slate-900 text-right">
                            @if ($rental)
                                <a href="{{ route('rental.show', $rental) }}" class="text-blue-600 hover:underline">
                                    {{ $rental->contract_number }}
                                </a>
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Tenant</dt>
                        <dd class="text-slate-900 text-right">{{ $tenantName }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Asset</dt>
                        <dd class="text-slate-900 text-right">{{ $assetName }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Billing cycle</dt>
                        <dd class="text-slate-900 text-right">{{ $rental?->billing_cycle ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Billing date (rental start)</dt>
                        <dd class="text-slate-900 text-right">
                            {{ $rental?->start_date ? \Illuminate\Support\Carbon::parse($rental->start_date)->format('d M Y') : '-' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Pay without penalty until</dt>
                        <dd class="text-slate-900 text-right">
                            {{ $quote['grace_ends_on'] ? \Illuminate\Support\Carbon::parse($quote['grace_ends_on'])->format('d M Y') : '-' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Last payment</dt>
                        <dd class="text-slate-900 text-right">
                            {{ $lastPaidOn ? \Illuminate\Support\Carbon::parse($lastPaidOn)->format('d M Y') : '-' }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Amounts --}}
            <div class="bg-white shadow rounded-xl p-6">
                <h2 class="text-xl font-semibold text-slate-900 mb-4">Amounts</h2>

                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Rental price</dt>
                        <dd class="text-slate-900">{{ $rp($payment->invoice_amount) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Penalty</dt>
                        <dd class="{{ (float) $payment->penalty > 0 ? 'text-red-600 font-medium' : 'text-slate-900' }}">
                            {{ $rp($payment->penalty) }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3">
                        <dt class="text-slate-700 font-medium">Total due</dt>
                        <dd class="text-slate-900 font-semibold">{{ $rp($payment->total_payment) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Paid so far</dt>
                        <dd class="text-slate-900">{{ $rp($payment->paid_amount) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3">
                        <dt class="text-slate-700 font-medium">Remaining</dt>
                        <dd class="text-lg font-semibold {{ (float) $payment->remaining_amount > 0 ? 'text-slate-900' : 'text-green-600' }}">
                            {{ $rp($payment->remaining_amount) }}
                        </dd>
                    </div>
                </dl>

                @if ($payment->status !== 'Cancelled' && (float) $payment->penalty > 0 && $quote['late_days'] > 0)
                    <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">
                        Penalty: {{ $quote['late_days'] }} late {{ \Illuminate\Support\Str::plural('day', $quote['late_days']) }}
                        &times; {{ \App\Models\Payment::PENALTY_PERCENT_PER_DAY }}% of the rental price per day
                        (maximum {{ \App\Models\Payment::PENALTY_CAP_PERCENT }}%)
                        @if ($quote['penalty_capped']) &mdash; the maximum has been reached @endif
                        @if ($quote['penalty_frozen']) &mdash; stopped growing when the rental price was paid @endif.
                    </p>
                @elseif (! in_array($payment->status, ['Paid', 'Cancelled'], true) && $quote['grace_ends_on'])
                    <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        No penalty yet. It starts the day after
                        {{ \Illuminate\Support\Carbon::parse($quote['grace_ends_on'])->format('d M Y') }}.
                    </p>
                @elseif ($payment->status === 'Cancelled')
                    <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        This contract was cancelled, so the invoice is closed. Money already received stays recorded.
                    </p>
                @endif

                @if ($canRecord)
                    <button type="button"
                        onclick="document.getElementById('record-payment-dialog').showModal()"
                        class="mt-5 w-full rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">
                        Record Payment
                    </button>
                @endif
            </div>

            {{-- Payment history --}}
            <div class="bg-white shadow rounded-xl p-6 md:col-span-2">
                <h2 class="text-xl font-semibold text-slate-900 mb-4">Payment History</h2>

                @if ($payment->transactions->isEmpty())
                    <p class="text-sm text-slate-500">No payment has been recorded for this invoice yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-slate-500 border-b border-slate-200">
                                    <th class="py-2 pr-4 font-medium">Date</th>
                                    <th class="py-2 pr-4 font-medium text-right">Amount</th>
                                    <th class="py-2 pr-4 font-medium">Method</th>
                                    <th class="py-2 pr-4 font-medium text-right">Days late</th>
                                    <th class="py-2 pr-4 font-medium text-right">Penalty then</th>
                                    <th class="py-2 pr-4 font-medium">Received by</th>
                                    <th class="py-2 pr-4 font-medium">Proof</th>
                                    <th class="py-2 font-medium">Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payment->transactions as $transaction)
                                    <tr class="border-b border-slate-100">
                                        <td class="py-2 pr-4 whitespace-nowrap">{{ $transaction->paid_on->format('d M Y') }}</td>
                                        <td class="py-2 pr-4 text-right whitespace-nowrap">{{ $rp($transaction->amount) }}</td>
                                        <td class="py-2 pr-4">{{ $transaction->payment_method ?? '-' }}</td>
                                        <td class="py-2 pr-4 text-right">{{ $transaction->late_days }}</td>
                                        <td class="py-2 pr-4 text-right whitespace-nowrap">{{ $rp($transaction->penalty_snapshot) }}</td>
                                        <td class="py-2 pr-4">{{ $transaction->receiver?->name ?? '-' }}</td>
                                        <td class="py-2 pr-4">
                                            @if ($transaction->payment_proof)
                                                <a href="{{ route('payment.transactions.proof', [$payment, $transaction]) }}"
                                                    target="_blank" rel="noopener"
                                                    class="text-blue-600 hover:underline">View</a>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="py-2 text-slate-600">{{ $transaction->note ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Record Payment popup --}}
    @if ($canRecord)
        <dialog id="record-payment-dialog"
            class="w-full max-w-lg rounded-2xl p-0 backdrop:bg-black/40">

            <form method="POST"
                action="{{ route('payment.transactions.store', $payment) }}"
                enctype="multipart/form-data"
                class="p-6 space-y-4">
                @csrf

                <h2 class="text-xl font-semibold text-slate-900">Record Payment</h2>

                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="paid_on" class="block mb-2 text-sm font-medium text-slate-700">Payment date</label>
                    <input type="date" id="paid_on" name="paid_on"
                        value="{{ old('paid_on', $today) }}"
                        max="{{ $today }}"
                        @if ($lastPaidOn) min="{{ $lastPaidOn }}" @endif
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">
                    <p class="text-xs text-slate-500 mt-1">
                        The penalty is calculated as of this date. Change it if the tenant paid earlier.
                    </p>
                </div>

                {{-- Live calculation (always calculated by the server) --}}
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm space-y-2">
                    <div class="flex justify-between"><span class="text-slate-500">Late days</span><span id="q-late">{{ $quote['late_days'] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Penalty</span><span id="q-penalty">{{ $rp($quote['penalty']) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Total due</span><span id="q-total">{{ $rp($quote['total_due']) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Already paid</span><span id="q-paid">{{ $rp($quote['paid']) }}</span></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 font-semibold text-slate-900">
                        <span>Remaining on this date</span><span id="q-remaining">{{ $rp($quote['remaining']) }}</span>
                    </div>
                </div>

                <div>
                    <label for="amount" class="block mb-2 text-sm font-medium text-slate-700">Amount received (Rp)</label>
                    <div class="flex gap-2">
                        <input type="number" id="amount" name="amount" min="1" step="1"
                            value="{{ old('amount') }}" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">
                        <button type="button" id="pay-full"
                            class="shrink-0 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 hover:bg-slate-100">
                            Pay full
                        </button>
                    </div>
                </div>

                <div>
                    <label for="payment_method" class="block mb-2 text-sm font-medium text-slate-700">Payment method</label>
                    <select id="payment_method" name="payment_method" required
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">
                        @foreach (['Cash', 'Transfer', 'QRIS', 'Virtual Account'] as $method)
                            <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="payment_proof" class="block mb-2 text-sm font-medium text-slate-700">Proof (optional)</label>
                    <input type="file" id="payment_proof" name="payment_proof"
                        accept="image/jpeg,image/png,application/pdf"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">
                    <p class="text-xs text-slate-500 mt-1">JPG, PNG or PDF. Maximum 5 MB.</p>
                </div>

                <div>
                    <label for="note" class="block mb-2 text-sm font-medium text-slate-700">Note (optional)</label>
                    <textarea id="note" name="note" rows="2" maxlength="500"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">{{ old('note') }}</textarea>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button"
                        onclick="document.getElementById('record-payment-dialog').close()"
                        class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">
                        Save Payment
                    </button>
                </div>
            </form>
        </dialog>

        <script>
            (function () {
                const quoteUrl = @json(route('payment.quote', $payment));
                const dateInput = document.getElementById('paid_on');
                const amountInput = document.getElementById('amount');
                let remaining = @json($quote['remaining']);

                const rupiah = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
                const setText = (id, text) => { document.getElementById(id).textContent = text; };

                async function refreshQuote() {
                    if (!dateInput.value) return;

                    try {
                        const response = await fetch(quoteUrl + '?date=' + encodeURIComponent(dateInput.value), {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!response.ok) return;

                        const q = await response.json();
                        remaining = q.remaining;
                        setText('q-late', q.late_days);
                        setText('q-penalty', rupiah(q.penalty));
                        setText('q-total', rupiah(q.total_due));
                        setText('q-paid', rupiah(q.paid));
                        setText('q-remaining', rupiah(q.remaining));
                        amountInput.max = q.remaining;
                    } catch (e) {
                    }
                }

                dateInput.addEventListener('change', refreshQuote);
                document.getElementById('pay-full').addEventListener('click', () => {
                    amountInput.value = remaining;
                });

                @if ($errors->any())
                    document.getElementById('record-payment-dialog').showModal();
                @endif
            })();
        </script>
    @endif
@endsection
