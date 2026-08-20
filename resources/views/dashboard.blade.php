@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

<div class="max-w-7xl mx-auto">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-8">

        <div>

            <h1 class="text-3xl font-bold">
                Dashboard
            </h1>

            <p class="text-gray-500">
                Asset Rental Overview{{ $selectedWilayahName ? " for {$selectedWilayahName}" : '' }}
            </p>

            @if($selectedWilayahName)
                <div class="mt-3 inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-sm font-medium text-slate-700">
                    Showing data for {{ $selectedWilayahName }} only
                </div>
            @endif

        </div>

        <form method="GET" action="{{ route('dashboard') }}">

            <select
                name="wilayah_id"
                onchange="this.form.submit()"
                class="rounded-lg border-gray-300">

                <option value="">
                    All Wilayah
                </option>

                @foreach($wilayahs as $wilayah)

                    <option
                        value="{{ $wilayah->id }}"
                        {{ $selectedWilayah == $wilayah->id ? 'selected' : '' }}>

                        {{ $wilayah->nama }}

                    </option>

                @endforeach

            </select>

        </form>

    </div>

    {{-- Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">

        <x-card
            title="Total Asset"
            :value="$totalAsset"
            color="blue"/>

        <x-card
            title="Total Tenant"
            :value="$totalTenant"
            color="green"/>

        <x-card
            title="Active Rental"
            :value="$activeRental"
            color="purple"/>

        <x-card
            title="Available"
            :value="$availableAsset"
            color="emerald"/>

        <x-card
            title="Occupied"
            :value="$occupiedAsset"
            color="red"/>

        <x-card
            title="Maintenance"
            :value="$maintenanceAsset"
            color="yellow"/>

        <x-card
            title="Overdue Payments"
            :value="$overduePaymentCount"
            color="red"/>

        <x-card
            title="Pending Rentals"
            :value="$pendingRentalCount"
            color="amber"/>

        <x-card
            title="Total Revenue"
            :value="number_format($totalRevenue, 2)"
            color="emerald"/>

    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow">

        <div class="px-6 py-4 border-b">

            <h2 class="font-semibold text-lg">

                Asset Summary by Wilayah

            </h2>

        </div>

        <div class="overflow-x-auto">

            <table class="min-w-full text-sm">

                <thead class="bg-gray-100">

                    <tr>

                        <th class="px-4 py-3 text-left">
                            Wilayah
                        </th>

                        <th class="px-4 py-3 text-center">
                            Asset
                        </th>

                        <th class="px-4 py-3 text-center">
                            Occupied
                        </th>

                        <th class="px-4 py-3 text-center">
                            Available
                        </th>

                        <th class="px-4 py-3 text-center">
                            Tenant
                        </th>

                        <th class="px-4 py-3 text-center">
                            Overdue
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($summary as $row)

                        <tr class="border-b hover:bg-gray-50">

                            <td class="px-4 py-3">

                                {{ $row['nama'] }}

                            </td>

                            <td class="px-4 py-3 text-center">

                                {{ $row['asset'] }}

                            </td>

                            <td class="px-4 py-3 text-center">

                                {{ $row['occupied'] }}

                            </td>

                            <td class="px-4 py-3 text-center">

                                {{ $row['available'] }}

                            </td>

                            <td class="px-4 py-3 text-center">

                                {{ $row['tenant'] }}

                            </td>

                            <td class="px-4 py-3 text-center">
                                {{ $row['overdue'] }}
                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6" class="text-center py-6 text-gray-500">

                                No data available.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection