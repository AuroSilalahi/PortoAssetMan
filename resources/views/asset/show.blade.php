@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-6 py-6">

        <x-page-header title="Asset Details" description="View asset details and current rental status.">
            <a href="{{ route('asset.index') }}" class="bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg">
                Back to Assets
            </a>
        </x-page-header>

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Left column: asset info --}}

            {{-- Left column: asset information --}}
            <div class="bg-white rounded-xl shadow p-6 lg:col-span-1">
                <h2 class="text-lg font-semibold text-gray-800">
                    Asset Information
                </h2>

                {{-- Basic Information --}}
                <dl class="mt-4 space-y-4 text-sm text-gray-700">
                    <div>
                        <dt class="text-gray-500">Asset Code</dt>
                        <dd class="font-semibold text-gray-900">
                            {{ $asset->asset_code }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Asset Name</dt>
                        <dd class="font-semibold text-gray-900">
                            {{ $asset->asset_name }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Category</dt>
                        <dd>{{ $asset->category?->name ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Wilayah</dt>
                        <dd>{{ $asset->wilayah?->nama ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-gray-500">Status</dt>
                        <dd>
                            <span
                                class="inline-flex rounded-full px-3 py-1 text-xs font-medium
                                    {{ $asset->status === 'Active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $asset->status ?? '-' }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>


            {{-- Right column: rental info + photos + history --}}
            <div class="bg-white rounded-xl shadow p-6 lg:col-span-2">

                {{-- Asset Notes --}}
                <div class="mt-6">
                    <h2 class="text-lg font-semibold text-gray-800">Asset Notes</h2>
                    <p class="mt-3 text-gray-700">{{ $asset->notes ?? 'No additional notes available.' }}</p>
                </div>

                {{-- Asset Photos --}}
                <div class="mt-6">
                    <div class="bg-white shadow rounded-xl p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">Asset Photos</h2>

                        @if($asset->photos->isNotEmpty())
                            <div x-data="{
                                                                photos: @js($asset->photos->values()->map(fn($photo) => [
                                                                    'url' => $photo->url,
                                                                    'name' => $photo->original_name,
                                                                ])),
                                                                current: 0,
                                                                lightbox: false,
                                                                next()     { this.current = (this.current + 1) % this.photos.length; },
                                                                previous() { this.current = (this.current - 1 + this.photos.length) % this.photos.length; }
                                                            }" @keydown.escape.window="lightbox = false"
                                @keydown.arrow-right.window="next()" @keydown.arrow-left.window="previous()">

                                {{-- Main image --}}
                                <div class="relative rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                                    <div class="flex items-center justify-center min-h-[420px] p-4">
                                        <img :src="photos[current].url" :alt="photos[current].name" @click="lightbox = true"
                                            class="max-h-[500px] max-w-full object-contain cursor-zoom-in rounded-lg">
                                    </div>

                                    <button type="button" @click="previous()" x-show="photos.length > 1"
                                        class="absolute left-4 top-1/2 -translate-y-1/2 rounded-full bg-black/50 hover:bg-black/70 text-white w-10 h-10 flex items-center justify-center transition">
                                        &#10094;
                                    </button>

                                    <button type="button" @click="next()" x-show="photos.length > 1"
                                        class="absolute right-4 top-1/2 -translate-y-1/2 rounded-full bg-black/50 hover:bg-black/70 text-white w-10 h-10 flex items-center justify-center transition">
                                        &#10095;
                                    </button>
                                </div>

                                {{-- Thumbnails --}}
                                <div x-show="photos.length > 1" class="mt-4 flex gap-3 overflow-x-auto pb-2">
                                    <template x-for="(photo, index) in photos" :key="index">
                                        <button type="button" @click="current = index"
                                            class="flex-shrink-0 rounded-lg overflow-hidden border-2 transition"
                                            :class="current === index ? 'border-blue-500' : 'border-slate-200 hover:border-slate-400'">
                                            <img :src="photo.url" :alt="photo.name" class="w-24 h-20 object-cover">
                                        </button>
                                    </template>
                                </div>

                                {{-- Fullscreen Lightbox --}}
                                <div x-show="lightbox" x-transition
                                    class="fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-6"
                                    @click.self="lightbox = false">

                                    <button type="button" @click="lightbox = false"
                                        class="absolute top-5 right-5 text-white text-3xl hover:text-gray-300">
                                        &times;
                                    </button>

                                    <button type="button" @click="previous()" x-show="photos.length > 1"
                                        class="absolute left-5 text-white text-4xl hover:text-gray-300">
                                        &#10094;
                                    </button>

                                    <img :src="photos[current].url" :alt="photos[current].name"
                                        class="max-h-[90vh] max-w-[90vw] object-contain">

                                    <button type="button" @click="next()" x-show="photos.length > 1"
                                        class="absolute right-5 text-white text-4xl hover:text-gray-300">
                                        &#10095;
                                    </button>
                                </div>

                            </div>
                        @else
                            <p class="text-sm text-slate-500">No photos uploaded for this asset.</p>
                        @endif
                    </div>
                </div>


            </div>
        </div>
        {{-- Asset Location --}}
        <div class="mt-6 bg-white rounded-xl shadow p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">
                        Asset Location
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Geographic location based on the saved asset coordinates.
                    </p>
                </div>
            </div>

            <x-location.map :latitude="$asset->latitude" :longitude="$asset->longitude" :name="$asset->asset_name"
                height="400px" />
        </div>
        <div class="mt-6 bg-white rounded-xl shadow p-6">
            {{-- Current Rental --}}
            <h2 class="text-lg font-semibold text-gray-800">Current Rental</h2>

            @if($currentRental)
                <div class="mt-4 rounded-lg border border-gray-200 p-4 text-sm text-gray-700">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <p class="text-gray-500">Tenant</p>
                            <p class="font-semibold">{{ $currentRental->tenant?->name ?? 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Contract</p>
                            <p class="font-semibold">{{ $currentRental->contract_number }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Status</p>
                            <p class="font-semibold">{{ $currentRental->status }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Billing Cycle</p>
                            <p class="font-semibold">{{ $currentRental->billing_cycle }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Start Date</p>
                            <p>{{ $currentRental->start_date }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">End Date</p>
                            <p>{{ $currentRental->end_date ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="mt-4 rounded-lg border border-dashed border-gray-300 p-6 text-center text-gray-500">
                    No current rental found for this asset.
                </div>
            @endif
            {{-- Rental History --}}
            <div class="mt-6">
                <h2 class="text-lg font-semibold text-gray-800">Rental History</h2>

                @if($rentalHistory->isNotEmpty())
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead>
                                <tr class="border-b border-gray-200 text-gray-500">
                                    <th class="px-4 py-3 font-medium">Tenant</th>
                                    <th class="px-4 py-3 font-medium">Contract</th>
                                    <th class="px-4 py-3 font-medium">Period</th>
                                    <th class="px-4 py-3 font-medium">Rental Status</th>
                                    <th class="px-4 py-3 font-medium">Payment</th>
                                    <th class="px-4 py-3 font-medium"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rentalHistory as $history)
                                                @php
                                                    $tenantName = $history->tenantWithTrashed?->name
                                                        ?? $history->tenant_name_snapshot
                                                        ?? 'Unknown Tenant';
                                                    $isDeletedTenant = (bool) $history->tenantWithTrashed?->deleted_at;

                                                    $paidCount = $history->payments->where('status', 'Paid')->count();
                                                    $overdueCount = $history->payments->where('status', 'Overdue')->count();
                                                    $unpaidCount = $history->payments->whereIn('status', ['Unpaid', 'Partial'])->count();
                                                    $totalPayments = $history->payments->count();

                                                    $statusColor = match ($history->status) {
                                                        'Active' => 'bg-green-100 text-green-700',
                                                        'Finished' => 'bg-gray-100 text-gray-600',
                                                        'Cancelled' => 'bg-red-100 text-red-600',
                                                        'Pending' => 'bg-yellow-100 text-yellow-700',
                                                        default => 'bg-gray-100 text-gray-600',
                                                    };
                                                @endphp
                                                <tr class="border-b border-gray-100 last:border-0 hover:bg-gray-50">
                                                    <td class="px-4 py-3 font-medium text-gray-900">
                                                        {{ $tenantName }}
                                                        @if($isDeletedTenant)
                                                            <span class="ml-1 text-xs text-gray-400">(deleted)</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-gray-700 font-mono text-xs">
                                                        {{ $history->contract_number }}
                                                    </td>
                                                    <td class="px-4 py-3 text-gray-600 text-xs whitespace-nowrap">
                                                        {{ \Carbon\Carbon::parse($history->start_date)->format('d M Y') }}
                                                        &rarr;
                                                        {{ $history->end_date
                                    ? \Carbon\Carbon::parse($history->end_date)->format('d M Y')
                                    : 'Ongoing' }}
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium {{ $statusColor }}">
                                                            {{ $history->status }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        @if($totalPayments === 0)
                                                            <span class="text-xs text-gray-400">No invoices</span>
                                                        @else
                                                            <div class="flex flex-wrap gap-1">
                                                                @if($paidCount > 0)
                                                                    <span
                                                                        class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">
                                                                        ✓ {{ $paidCount }} Paid
                                                                    </span>
                                                                @endif
                                                                @if($overdueCount > 0)
                                                                    <span
                                                                        class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">
                                                                        ⚠ {{ $overdueCount }} Overdue
                                                                    </span>
                                                                @endif
                                                                @if($unpaidCount > 0)
                                                                    <span
                                                                        class="inline-flex items-center gap-1 rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-medium text-yellow-700">
                                                                        ○ {{ $unpaidCount }} Pending
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <a href="{{ route('rental.show', $history) }}"
                                                            class="text-xs text-blue-600 hover:underline whitespace-nowrap">
                                                            View &rarr;
                                                        </a>
                                                    </td>
                                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="mt-4 rounded-lg border border-dashed border-gray-300 p-6 text-center text-gray-500">
                        No rental history found for this asset.
                    </div>
                @endif
            </div>
        </div>

    </div>
@endsection