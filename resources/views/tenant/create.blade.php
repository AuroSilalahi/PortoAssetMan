@extends('layouts.app')

@section('content')

    <div class="max-w-7xl mx-auto">

        <x-page-header title="Create Rental Contract" description="Register a new tenant and create a rental contract.">

            <a href="{{ route('tenant.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                Back
            </a>

        </x-page-header>

        <form action="{{ route('tenant.store') }}" method="POST">

            @csrf

            {{-- ============================= --}}
            {{-- Tenant Information --}}
            {{-- ============================= --}}

            <div class="bg-white rounded-xl shadow-md p-6 mb-8">

                <div class="border-b pb-4 mb-6">

                    <h2 class="text-xl font-semibold">
                        👤 Tenant Information
                    </h2>

                    <p class="text-gray-500 text-sm">
                        Fill tenant identity information.
                    </p>

                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="col-span-full">

    <label class="inline-flex items-center gap-2">

        <input
            type="checkbox"
            id="use_existing_tenant"
            name="use_existing_tenant"
            value="1"
            {{ old('use_existing_tenant') ? 'checked' : '' }}>

        <span class="font-medium">
            Use Existing Tenant
        </span>

    </label>

</div>
<div
    id="existing-tenant-wrapper"
    class="col-span-full hidden">

    <label class="block mb-2 font-medium">
        Existing Tenant
    </label>

    <select
        id="existing_tenant"
        name="existing_tenant_id"
        class="w-full rounded-lg border border-gray-300 px-3 py-2">

        <option value="">
            -- Select Existing Tenant --
        </option>

        @foreach($tenants as $tenant)

            <option
                value="{{ $tenant->id }}"

                data-code="{{ $tenant->tenant_code }}"
                data-name="{{ $tenant->name }}"
                data-nik="{{ $tenant->nik }}"
                data-phone="{{ $tenant->phone }}"
                data-email="{{ $tenant->email }}"
                data-address="{{ $tenant->address }}"
                data-npwp="{{ $tenant->npwp }}"
                data-emergency="{{ $tenant->emergency_contact }}"
                data-notes="{{ $tenant->notes }}">

                {{ $tenant->tenant_code }}
                -
                {{ $tenant->name }}

            </option>

        @endforeach

    </select>

</div>

                    {{-- Tenant Code --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            Tenant Code
                        </label>

                        <input type="text" readonly name="tenant_code" value="{{ $tenantCode }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                        @error('tenant_code')
                            <p class="text-red-500 text-sm mt-1">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>

                    {{-- Tenant Name --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            Tenant Name
                        </label>

                        <input type="text" name="name" value="{{ old('name') }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                        @error('name')
                            <p class="text-red-500 text-sm mt-1">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>

                    {{-- NIK --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            NIK
                        </label>

                        <input type="tel" inputmode="numeric" maxlength="16" name="nik" value="{{ old('nik') }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                        @error('nik')
                            <p class="text-red-500 text-sm mt-1">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>

                    {{-- Phone --}}
                    <div>
                        <label class="block mb-2 font-medium text-gray-700">
                            Phone
                        </label>
                        <div class="flex rounded-lg shadow-sm">
                            <!-- Country Code Prefix -->
                            <span
                                class="inline-flex items-center px-4 rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 text-gray-600 font-medium">
                                +62
                            </span>

                            <!-- Phone Input Box -->
                            <input type="tel" inputmode="numeric" maxlength="13" name="phone" value="{{ old('phone') }}"
                                class="block w-full min-w-0 flex-1 rounded-none rounded-r-lg border border-gray-300 bg-gray-50 px-3 py-2 text-gray-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:bg-white transition outline-none"
                                placeholder="812345678">
                        </div>
                    </div>

                    {{-- Email --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            Email
                        </label>

                        <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                    </div>

                    {{-- NPWP --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            NPWP
                        </label>

                        <input type="text" maxlength="16" name="npwp" value="{{ old('npwp') }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                    </div>

                </div>

                {{-- Address --}}
                <div class="mt-6">

                    <label class="block mb-2 font-medium">
                        Address
                    </label>

                    <textarea name="address" rows="3" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">{{ old('address') }}</textarea>

                </div>

                {{-- Emergency Contact --}}
                <div class="mt-6">

                    <label class="block mb-2 font-medium">
                        Emergency Contact
                    </label>

                    <input type="text" name="emergency_contact" value="{{ old('emergency_contact') }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                </div>

                {{-- Notes --}}
                <div class="mt-6">

                    <label class="block mb-2 font-medium">
                        Notes
                    </label>

                    <textarea name="notes" rows="3" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">{{ old('notes') }}</textarea>

                </div>

            </div>

            {{-- ============================= --}}
            {{-- Rental Information --}}
            {{-- ============================= --}}

            <div class="bg-white rounded-xl shadow-md p-6 mb-8">

                <div class="border-b pb-4 mb-6">

                    <h2 class="text-xl font-semibold">
                        🏠 Rental Information
                    </h2>

                    <p class="text-gray-500 text-sm">
                        Fill rental contract.
                    </p>

                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    {{-- Asset --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            Asset
                        </label>

                        <select name="asset_id" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                            <option value="">
                                -- Select Asset --
                            </option>

                            @foreach($assets as $asset)

                                <option value="{{ $asset->id }}" {{ old('asset_id') == $asset->id ? 'selected' : '' }}>

                                    {{ $asset->asset_code }}
                                    -
                                    {{ $asset->asset_name }}

                                </option>

                            @endforeach

                        </select>

                        @error('asset_id')
                            <p class="text-red-500 text-sm mt-1">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>

                    {{-- Billing Cycle --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            Billing Cycle
                        </label>

                        <select name="billing_cycle" id="billing_cycle" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                            <option value="Weekly">Weekly</option>
                            <option value="Monthly">Monthly</option>
                            <option value="Yearly">Yearly</option>

                        </select>

                    </div>

                    {{-- Contract Number --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            Contract Number
                        </label>

                        <input type="text" readonly name="contract_number" value="{{ $contract }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                    </div>

                    {{-- Rental Price --}}
                    <div>
                        <label class="block mb-2 font-medium text-gray-700">
                            Rental Price
                        </label>

                        <div class="flex rounded-lg shadow-sm">

                            <span
                                class="inline-flex items-center px-4 rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 text-gray-600 font-medium">
                                Rp
                            </span>

                            <input id="price" type="text" name="price" value="{{ old('price') }}" inputmode="numeric"
                                autocomplete="off" class="block w-full rounded-r-lg border border-gray-300 bg-gray-50 px-3 py-2
                        focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:bg-white transition" placeholder="0">

                        </div>
                    </div>

                    {{-- Start Date --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            Start Date
                        </label>

                        <input type="date" id="start_date" name="start_date" value="{{ old('start_date') }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                    </div>

                    {{-- End Date --}}
                    <div>

                        <label class="block mb-2 font-medium">
                            End Date
                        </label>

                        <input type="date" id="end_date" name="end_date" value="{{ old('end_date') }}" readonly class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                focus:bg-white transition">

                    </div>

                    {{-- Deposit --}}
                    <div>
                        <label class="block mb-2 font-medium text-gray-700">
                            Deposit
                        </label>

                        <div class="flex rounded-lg shadow-sm">

                            <span
                                class="inline-flex items-center px-4 rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 text-gray-600 font-medium">
                                Rp
                            </span>

                            <input id="deposit" type="text" name="deposit" value="{{ old('deposit') }}" inputmode="numeric"
                                autocomplete="off" class="block w-full rounded-r-lg border border-gray-300 bg-gray-50 px-3 py-2
                        focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:bg-white transition" placeholder="0">

                        </div>
                    </div>

                </div>

            </div>

            {{-- Buttons --}}
            <div class="flex justify-end gap-3">

                <a href="{{ route('tenant.index') }}"
                    class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-5 py-2 rounded-lg">

                    Cancel

                </a>

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg">

                    Save Rental

                </button>

            </div>

        </form>

    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const billing = document.getElementById('billing_cycle');
                const start = document.getElementById('start_date');
                const end = document.getElementById('end_date');
                const price = document.getElementById('price');
                const deposit = document.getElementById('deposit');

                // --- Currency Logic ---
                function formatRupiah(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    e.target.value = value ? Number(value).toLocaleString('id-ID') : '';
                }

                price.addEventListener('input', formatRupiah);
                deposit.addEventListener('input', formatRupiah);

                // --- Date Logic ---
                function calculateEndDate() {
                    if (!start.value || !billing.value) return;

                    let date = new Date(start.value);

                    switch (billing.value) {
                        case 'Weekly': date.setDate(date.getDate() + 7); break;
                        case 'Monthly': date.setMonth(date.getMonth() + 1); break;
                        case 'Yearly': date.setFullYear(date.getFullYear() + 1); break;
                    }

                    // Convert to YYYY-MM-DD for the date input UI
                    end.value = date.toISOString().split('T')[0];
                    console.log("New End Date calculated:", end.value);
                }

                billing.addEventListener('change', calculateEndDate);
                start.addEventListener('change', calculateEndDate);
            });

            const checkbox = document.getElementById('use_existing_tenant');
const existingWrapper = document.getElementById('existing-tenant-wrapper');
const newTenantForm = document.getElementById('new-tenant-form');

function toggleTenantMode() {

    if (checkbox.checked) {

        existingWrapper.classList.remove('hidden');
        newTenantForm.classList.add('hidden');

    } else {

        existingWrapper.classList.add('hidden');
        newTenantForm.classList.remove('hidden');

    }

}

checkbox.addEventListener('change', toggleTenantMode);

toggleTenantMode();
        </script>
    @endpush

@endsection