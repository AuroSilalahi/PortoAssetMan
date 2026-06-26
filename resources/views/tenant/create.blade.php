@extends('layouts.app')

@section('content')

<div class="container mx-auto px-6 py-6">

    {{-- Header --}}
    <div class="mb-6">

        <h1 class="text-2xl font-bold text-gray-800">
            Create Tenant
        </h1>

        <p class="text-gray-500 text-sm">
            Fill in the information below to register a new tenant.
        </p>

    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())

        <div class="mb-5 rounded-lg border border-red-300 bg-red-50 p-4">

            <h3 class="font-semibold text-red-700 mb-2">
                Please fix the following errors:
            </h3>

            <ul class="list-disc list-inside text-red-600">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    <div class="bg-white rounded-xl shadow">

        <form action="{{ route('tenant.store') }}" method="POST">

            @csrf

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Tenant Code --}}
                <div>

                    <label class="block mb-2 font-medium">
                        Tenant Code <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="tenant_code"
                        value="{{ old('tenant_code') }}"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >

                    @error('tenant_code')

                        <small class="text-red-500">
                            {{ $message }}
                        </small>

                    @enderror

                </div>

                {{-- Name --}}
                <div>

                    <label class="block mb-2 font-medium">
                        Full Name <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >

                    @error('name')

                        <small class="text-red-500">
                            {{ $message }}
                        </small>

                    @enderror

                </div>

                {{-- NIK --}}
                <div>

                    <label class="block mb-2 font-medium">
                        NIK <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="nik"
                        value="{{ old('nik') }}"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >

                    @error('nik')

                        <small class="text-red-500">
                            {{ $message }}
                        </small>

                    @enderror

                </div>

                {{-- Phone --}}
                <div>

                    <label class="block mb-2 font-medium">
                        Phone Number
                    </label>

                    <input
                        type="text"
                        name="phone"
                        value="{{ old('phone') }}"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >

                </div>

                {{-- Email --}}
                <div>

                    <label class="block mb-2 font-medium">
                        Email
                    </label>

                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >

                </div>

                {{-- NPWP --}}
                <div>

                    <label class="block mb-2 font-medium">
                        NPWP
                    </label>

                    <input
                        type="text"
                        name="npwp"
                        value="{{ old('npwp') }}"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >

                </div>

                {{-- Emergency Contact --}}
                <div class="md:col-span-2">

                    <label class="block mb-2 font-medium">
                        Emergency Contact
                    </label>

                    <input
                        type="text"
                        name="emergency_contact"
                        value="{{ old('emergency_contact') }}"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >

                </div>

                {{-- Address --}}
                <div class="md:col-span-2">

                    <label class="block mb-2 font-medium">
                        Address
                    </label>

                    <textarea
                        name="address"
                        rows="4"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >{{ old('address') }}</textarea>

                </div>

                {{-- Notes --}}
                <div class="md:col-span-2">

                    <label class="block mb-2 font-medium">
                        Notes
                    </label>

                    <textarea
                        name="notes"
                        rows="4"
                        class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200"
                    >{{ old('notes') }}</textarea>

                </div>

            </div>

            {{-- Footer --}}
            <div class="border-t bg-gray-50 px-6 py-4 flex justify-end gap-3">

                <a
                    href="{{ route('tenant.index') }}"
                    class="px-5 py-2 rounded-lg border hover:bg-gray-100"
                >

                    Cancel

                </a>

                <button
                    type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg shadow"
                >

                    Save Tenant

                </button>

            </div>

        </form>

    </div>

</div>

@endsection
