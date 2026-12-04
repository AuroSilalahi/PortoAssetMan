{{-- Place in resources/views/tenant/edit.blade.php --}}
@extends('layouts.app')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                  focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:bg-white transition';
    @endphp

    <div class="container mx-auto px-6 py-6">

        <x-page-header title="Edit Tenant" description="Update {{ $tenant->name }}'s identity and contact details.">
            <a href="{{ route('tenant.index') }}" class="bg-gray-200 hover:bg-gray-300 text-slate-700 px-4 py-2 rounded-lg">
                Back to Tenants
            </a>
        </x-page-header>

        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                Some details need your attention. Check the fields marked below.
            </div>
        @endif

        <div class="bg-white shadow rounded-xl overflow-hidden">

            <form action="{{ route('tenant.update', $tenant) }}" method="POST" class="space-y-6 p-6">
                @csrf
                @method('PUT')

                <div class="bg-white rounded-xl shadow-md p-6">

                    <div class="border-b pb-4 mb-6">
                        <h2 class="text-xl font-semibold">👤 Tenant Information</h2>
                        <p class="text-gray-500 text-sm">NIK and phone number are required to identify the tenant.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        {{-- Tenant Code (fixed once created) --}}
                        <div>
                            <label class="block mb-2 font-medium">Tenant Code</label>
                            <input type="text" name="tenant_code" value="{{ old('tenant_code', $tenant->tenant_code) }}"
                                readonly class="{{ $input }} bg-gray-100 cursor-not-allowed">
                            <p class="text-xs text-gray-500 mt-1">The code is fixed and cannot be changed.</p>
                            @error('tenant_code')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Tenant Name --}}
                        <div>
                            <label class="block mb-2 font-medium">
                                Tenant Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name', $tenant->name) }}" maxlength="150"
                                required class="{{ $input }}">
                            @error('name')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- NIK --}}
                        <div>
                            <label class="block mb-2 font-medium">
                                NIK <span class="text-red-500">*</span>
                            </label>
                            <input type="tel" inputmode="numeric" maxlength="16" name="nik"
                                value="{{ old('nik', $tenant->nik) }}" required class="{{ $input }}">
                            <p class="text-xs text-gray-500 mt-1">16 digits.</p>
                            @error('nik')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Phone --}}
                        <div>
                            <label class="block mb-2 font-medium">
                                Phone <span class="text-red-500">*</span>
                            </label>
                            <input type="tel" inputmode="numeric" maxlength="16" name="phone"
                                value="{{ old('phone', $tenant->phone) }}" placeholder="08123456789" required
                                class="{{ $input }}">
                            @error('phone')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div>
                            <label class="block mb-2 font-medium">Email</label>
                            <input type="email" name="email" value="{{ old('email', $tenant->email) }}"
                                class="{{ $input }}">
                            @error('email')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- NPWP --}}
                        <div>
                            <label class="block mb-2 font-medium">NPWP</label>
                            <input type="text" maxlength="30" name="npwp" value="{{ old('npwp', $tenant->npwp) }}"
                                class="{{ $input }}">
                            @error('npwp')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                    {{-- Address --}}
                    <div class="mt-6">
                        <label class="block mb-2 font-medium">Address</label>
                        <textarea name="address" rows="3" class="{{ $input }}">{{ old('address', $tenant->address) }}</textarea>
                        @error('address')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Emergency Contact --}}
                    <div class="mt-6">
                        <label class="block mb-2 font-medium">Emergency Contact</label>
                        <input type="text" name="emergency_contact"
                            value="{{ old('emergency_contact', $tenant->emergency_contact) }}" class="{{ $input }}">
                        @error('emergency_contact')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Notes --}}
                    <div class="mt-6">
                        <label class="block mb-2 font-medium">Notes</label>
                        <textarea name="notes" rows="3" class="{{ $input }}">{{ old('notes', $tenant->notes) }}</textarea>
                        @error('notes')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                <div class="flex flex-col gap-3 md:flex-row md:justify-end">
                    <a href="{{ route('tenant.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </a>

                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">
                        Save changes
                    </button>
                </div>

            </form>

        </div>

    </div>
@endsection