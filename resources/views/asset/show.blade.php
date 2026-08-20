@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-6 py-6">

        <x-page-header title="Asset Details" description="View asset details and current rental status.">
            <a href="{{ route('asset.index') }}" class="bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg">
                Back to Assets
            </a>
        </x-page-header>

        <div class="grid gap-6 lg:grid-cols-3">

            <div class="bg-white rounded-xl shadow p-6 lg:col-span-1">
                <h2 class="text-lg font-semibold text-gray-800">Asset Information</h2>

                <dl class="mt-4 space-y-3 text-sm text-gray-700">
                    <div>
                        <dt class="text-gray-500">Code</dt>
                        <dd class="font-semibold text-gray-900">{{ $asset->asset_code }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Name</dt>
                        <dd class="font-semibold text-gray-900">{{ $asset->asset_name }}</dd>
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
                        <dd>{{ $asset->status }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Condition</dt>
                        <dd>{{ $asset->condition ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Description</dt>
                        <dd>{{ $asset->description ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white rounded-xl shadow p-6 lg:col-span-2">
                <h2 class="text-lg font-semibold text-gray-800">Current Rental</h2>

                @if($asset->rentals->isNotEmpty())
                    @php
                        $rental = $asset->rentals->first();
                    @endphp

                    <div class="mt-4 rounded-lg border border-gray-200 p-4 text-sm text-gray-700">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-gray-500">Tenant</p>
                                <p class="font-semibold">{{ $rental->tenant?->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Contract</p>
                                <p class="font-semibold">{{ $rental->contract_number }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Status</p>
                                <p class="font-semibold">{{ $rental->status }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Billing Cycle</p>
                                <p class="font-semibold">{{ $rental->billing_cycle }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Start Date</p>
                                <p>{{ $rental->start_date }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">End Date</p>
                                <p>{{ $rental->end_date ?? '-' }}</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="mt-4 rounded-lg border border-dashed border-gray-300 p-6 text-center text-gray-500">
                        No current rental found for this asset.
                    </div>
                @endif

                <div class="mt-6">
                    <h2 class="text-lg font-semibold text-gray-800">Asset Notes</h2>
                    <p class="mt-3 text-gray-700">{{ $asset->notes ?? 'No additional notes available.' }}</p>
                </div>

                <div>
                    <div class="bg-white shadow rounded-xl p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">
                            Asset Photo
                        </h2>

                        @if($asset->photos->isNotEmpty())
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach($asset->photos as $photo)
                                    <div class="rounded-xl overflow-hidden border border-slate-200">
                                        <img src="{{ $photo->url }}" alt="{{ $photo->original_name }}"
                                            class="w-full h-64 object-cover">
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-slate-500">
                                No photos uploaded for this asset.
                            </p>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection