@extends('layouts.app')

@section('content')

    <div class="container mx-auto px-6 py-6">

        <x-page-header title="Create Rental Contract" description="Create a new rental agreement with tenant, asset, and payment details.">

            <a href="{{ route('tenant.index') }}" class="bg-gray-200 hover:bg-gray-300 text-slate-700 px-4 py-2 rounded-lg">
                Back to Tenants
            </a>

        </x-page-header>

        <div class="bg-white shadow rounded-xl overflow-hidden">

            <form action="{{ route('rental.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6 p-6">

                @csrf

                @include('rental.partials.tenant')

                @include('rental.partials.rental')

                @include('rental.partials.payment')

                <div class="flex flex-col gap-3 md:flex-row md:justify-end">

                    <a href="{{ route('tenant.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </a>

                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">
                        Save Rental
                    </button>

                </div>

            </form>

        </div>

    </div>

    @push('scripts')
        @include('rental.partials.scripts')
    @endpush

@endsection