@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- Dashboard styles (scoped inline so we don't pollute global CSS) --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    @push('styles')
        <style>
            .dash-gradient-blue {
                background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%);
            }

            .dash-gradient-emerald {
                background: linear-gradient(135deg, #059669 0%, #34d399 100%);
            }

            .dash-gradient-violet {
                background: linear-gradient(135deg, #7c3aed 0%, #a78bfa 100%);
            }

            .dash-gradient-amber {
                background: linear-gradient(135deg, #d97706 0%, #fbbf24 100%);
            }

            .dash-gradient-rose {
                background: linear-gradient(135deg, #be123c 0%, #fb7185 100%);
            }

            .dash-gradient-slate {
                background: linear-gradient(135deg, #334155 0%, #64748b 100%);
            }

            .stat-card {
                position: relative;
                overflow: hidden;
                border-radius: 1rem;
                padding: 1.5rem;
                color: white;
                transition: transform .2s, box-shadow .2s;
            }

            .stat-card:hover {
                transform: translateY(-3px);
                box-shadow: 0 12px 28px rgba(0, 0, 0, .18);
            }

            .stat-card .bg-icon {
                position: absolute;
                right: -10px;
                bottom: -10px;
                font-size: 5rem;
                opacity: .12;
                line-height: 1;
                user-select: none;
            }

            .occupancy-bar {
                height: 8px;
                border-radius: 999px;
                background: #e2e8f0;
                overflow: hidden;
            }

            .occupancy-fill {
                height: 100%;
                border-radius: 999px;
                transition: width 1s ease;
            }

            .activity-dot {
                width: 10px;
                height: 10px;
                border-radius: 50%;
                flex-shrink: 0;
                margin-top: 4px;
            }
        </style>
    @endpush

    <div class="max-w-7xl mx-auto space-y-8">

        {{-- ── Header ─────────────────────────────────────────────────────────── --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
                    Dashboard
                    @if($selectedWilayahName)
                        <span class="ml-2 text-lg font-semibold text-blue-600">— {{ $selectedWilayahName }}</span>
                    @endif
                </h1>
                <p class="mt-1 text-gray-500 text-sm">
                    {{ now()->format('l, d F Y') }} &nbsp;·&nbsp; Asset Rental Overview
                </p>
            </div>

            @if(auth()->user()->hasGlobalAccess())
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                    <label class="text-sm text-gray-500">Region:</label>
                    <select name="wilayah_id" onchange="this.form.submit()"
                        class="rounded-lg border border-gray-300 text-sm px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Wilayah</option>
                        @foreach($wilayahs as $wilayah)
                            <option value="{{ $wilayah->id }}" {{ $selectedWilayah == $wilayah->id ? 'selected' : '' }}>
                                {{ $wilayah->nama }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        {{-- ── KPI Stat Cards ───────────────────────────────────────────────── --}}
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">

            <div class="stat-card dash-gradient-blue col-span-2 md:col-span-1">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-80">Total Assets</p>
                <p class="mt-1 text-4xl font-black">{{ $totalAsset }}</p>
                <p class="mt-1 text-xs opacity-70">{{ $occupancyRate }}% occupied &nbsp;·&nbsp; {{ $reservedAsset }} reserved</p>
                <span class="bg-icon">🏢</span>
            </div>

            <div class="stat-card dash-gradient-emerald">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-80">Available</p>
                <p class="mt-1 text-4xl font-black">{{ $availableAsset }}</p>
                <p class="mt-1 text-xs opacity-70">Ready to rent</p>
                <span class="bg-icon">✅</span>
            </div>

            <div class="stat-card dash-gradient-violet">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-80">Active Rentals</p>
                <p class="mt-1 text-4xl font-black">{{ $activeRental }}</p>
                <p class="mt-1 text-xs opacity-70">{{ $totalTenant }} tenants</p>
                <span class="bg-icon">📋</span>
            </div>

            <div class="stat-card dash-gradient-rose">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-80">Overdue</p>
                <p class="mt-1 text-4xl font-black">{{ $overduePaymentCount }}</p>
                <p class="mt-1 text-xs opacity-70">Payments overdue</p>
                <span class="bg-icon">⚠️</span>
            </div>

            <div class="stat-card dash-gradient-amber">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-80">Maintenance</p>
                <p class="mt-1 text-4xl font-black">{{ $maintenanceAsset }}</p>
                <p class="mt-1 text-xs opacity-70">Assets offline</p>
                <span class="bg-icon">🔧</span>
            </div>

            <div class="stat-card dash-gradient-slate">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-80">Pending</p>
                <p class="mt-1 text-4xl font-black">{{ $pendingRentalCount }}</p>
                <p class="mt-1 text-xs opacity-70">Rentals pending</p>
                <span class="bg-icon">⏳</span>
            </div>

        </div>

        {{-- ── Revenue Banner ────────────────────────────────────────────────── --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center gap-6">
                <div class="flex-shrink-0 w-14 h-14 rounded-xl bg-emerald-100 flex items-center justify-center text-2xl">
                    💰
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-medium">Rent Received</p>
                    <p class="text-3xl font-black text-emerald-600 mt-0.5">
                        {{ idr($rentReceived) }}
                    </p>
                    <p class="text-xs text-gray-400 mt-1">Rent received on all contracts (penalties not included)</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center gap-6">
                <div class="flex-shrink-0 w-14 h-14 rounded-xl bg-amber-100 flex items-center justify-center text-2xl">
                    📥
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-medium">Rent Still Pending</p>
                    <p class="text-3xl font-black text-amber-600 mt-0.5">
                        {{ idr($rentPending) }}
                    </p>
                    <p class="text-xs text-gray-400 mt-1">Rent not yet received on open invoices</p>
                </div>
            </div>

        </div>

        {{-- ── Occupancy Progress + Summary Table ─────────────────────────────── --}}
        <div class="grid grid-cols-1 xl:grid-cols-5 gap-6">

            {{-- Occupancy by Region --}}
            <div class="xl:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="font-bold text-slate-800 text-lg mb-5">Occupancy by Region</h2>

                @forelse($summary as $row)
                    @php
                        $rate = $row['asset'] > 0 ? round(($row['occupied'] / $row['asset']) * 100) : 0;
                        $barColor = $rate >= 80 ? '#16a34a' : ($rate >= 50 ? '#d97706' : '#3b82f6');
                    @endphp
                    <div class="mb-5 last:mb-0">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-sm font-semibold text-slate-700">{{ $row['nama'] }}</span>
                            <span class="text-sm font-bold" style="color: {{ $barColor }}">{{ $rate }}%</span>
                        </div>
                        <div class="occupancy-bar">
                            <div class="occupancy-fill" style="width: {{ $rate }}%; background: {{ $barColor }};"></div>
                        </div>
                        <div class="flex justify-between mt-1.5 text-xs text-gray-400">
                            <span>{{ $row['occupied'] }}/{{ $row['asset'] }} occupied</span>
                            @if($row['overdue'] > 0)
                                <span class="text-red-500 font-semibold">⚠ {{ $row['overdue'] }} overdue</span>
                            @else
                                <span class="text-green-600">✓ No overdue</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 text-center py-8">No region data available.</p>
                @endforelse
            </div>

            {{-- Summary Table --}}
            <div class="xl:col-span-3 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-bold text-slate-800 text-lg">Asset Summary by Wilayah</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
                                <th class="px-5 py-3 text-left font-semibold">Region</th>
                                <th class="px-4 py-3 text-center font-semibold">Total</th>
                                <th class="px-4 py-3 text-center font-semibold">Occupied</th>
                                <th class="px-4 py-3 text-center font-semibold">Available</th>
                                <th class="px-4 py-3 text-center font-semibold">Reserved</th>
                                <th class="px-4 py-3 text-center font-semibold">Tenants</th>
                                <th class="px-4 py-3 text-center font-semibold">Overdue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($summary as $row)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $row['nama'] }}</td>
                                    <td class="px-4 py-3.5 text-center text-slate-600">{{ $row['asset'] }}</td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span
                                            class="inline-flex rounded-full bg-purple-100 text-purple-700 px-2.5 py-0.5 text-xs font-semibold">
                                            {{ $row['occupied'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span
                                            class="inline-flex rounded-full bg-green-100 text-green-700 px-2.5 py-0.5 text-xs font-semibold">
                                            {{ $row['available'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span
                                            class="inline-flex rounded-full bg-amber-100 text-amber-700 px-2.5 py-0.5 text-xs font-semibold">
                                            {{ $row['reserved'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-slate-600">{{ $row['tenant'] }}</td>
                                    <td class="px-4 py-3.5 text-center">
                                        @if($row['overdue'] > 0)
                                            <span
                                                class="inline-flex rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-semibold">
                                                {{ $row['overdue'] }}
                                            </span>
                                        @else
                                            <span class="text-green-500 text-xs">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-10 text-gray-400 text-sm">No data available.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- ── Bottom Row: Expirations + Recent Payments ────────────────────── --}}
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

            {{-- Upcoming Lease Expirations --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="font-bold text-slate-800 text-lg">⏰ Expiring Soon</h2>
                    <span class="text-xs text-gray-400">Next 30 days</span>
                </div>

                @forelse($upcomingExpirations as $rental)
                    @php
                        $daysLeft = now()->startOfDay()
                            ->diffInDays(\Carbon\Carbon::parse($rental->end_date)->startOfDay(), false);
                        $urgency = $daysLeft <= 7
                            ? 'bg-red-100 text-red-700 border-red-200'
                            : ($daysLeft <= 14 ? 'bg-amber-100 text-amber-700 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-100');
                    @endphp
                    <div class="flex items-center gap-4 py-3 border-b border-gray-50 last:border-0">
                        <div
                            class="flex-shrink-0 text-center w-14 h-14 rounded-xl border {{ $urgency }} flex flex-col items-center justify-center">
                            <span class="text-xl font-black leading-none">{{ $daysLeft }}</span>
                            <span class="text-[10px] font-semibold uppercase leading-tight mt-0.5">days</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-slate-800 text-sm truncate">
                                {{ $rental->asset?->asset_name ?? $rental->asset_name_snapshot ?? '—' }}
                            </p>
                            <p class="text-xs text-gray-500 truncate">
                                {{ $rental->tenant?->name ?? $rental->tenant_name_snapshot ?? '—' }}
                                &nbsp;·&nbsp; {{ $rental->contract_number }}
                            </p>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <p class="text-xs text-gray-400">Ends</p>
                            <p class="text-xs font-semibold text-slate-700">
                                {{ \Carbon\Carbon::parse($rental->end_date)->format('d M Y') }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <span class="text-4xl mb-3">🎉</span>
                        <p class="text-sm font-semibold text-slate-600">No leases expiring in the next 30 days</p>
                        <p class="text-xs text-gray-400 mt-1">All contracts are up to date</p>
                    </div>
                @endforelse
            </div>

            {{-- Recent Payment Activity --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="font-bold text-slate-800 text-lg">💳 Recent Payments</h2>
                    <a href="{{ route('payment.index') }}" class="text-xs text-blue-600 hover:underline">View all</a>
                </div>

                @forelse($recentPayments as $payment)
                    @php
                        $dotColor = match ($payment->status) {
                            'Paid' => 'background:#16a34a',
                            'Overdue' => 'background:#dc2626',
                            'Partial' => 'background:#d97706',
                            default => 'background:#94a3b8',
                        };
                        $badge = match ($payment->status) {
                            'Paid' => 'bg-green-100 text-green-700',
                            'Overdue' => 'bg-red-100 text-red-700',
                            'Partial' => 'bg-amber-100 text-amber-700',
                            default => 'bg-gray-100 text-gray-600',
                        };
                    @endphp
                    <div class="flex items-start gap-3 py-3 border-b border-gray-50 last:border-0">
                        <div class="activity-dot mt-1" style="{{ $dotColor }}"></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-slate-800 truncate">
                                {{ $payment->invoice_number }}
                            </p>
                            <p class="text-xs text-gray-500 truncate">
                                {{ $payment->rental?->tenant?->name ?? '—' }}
                                &nbsp;·&nbsp;
                                {{ $payment->rental?->asset?->asset_name ?? '—' }}
                            </p>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $badge }}">
                                {{ $payment->status }}
                            </span>
                            <p class="text-xs text-gray-400 mt-1">
                                {{ idr($payment->invoice_amount) }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <span class="text-4xl mb-3">📭</span>
                        <p class="text-sm font-semibold text-slate-600">No recent payment activity</p>
                    </div>
                @endforelse
            </div>

        </div>

    </div>

@endsection