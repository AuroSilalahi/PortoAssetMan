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

                <div class="col-span-full">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" id="use_existing_tenant" name="use_existing_tenant" value="1" {{ old('use_existing_tenant') ? 'checked' : '' }}>
                        <span class="font-medium">Use Existing Tenant</span>
                    </label>
                </div>

                <!-- <span class="font-medium">
                    Use Existing Tenant
                </span> -->

            </label>

        </div>
        <div id="existing-tenant-wrapper" class="col-span-full hidden">

            <label class="block mb-2 font-medium">
                Existing Tenant
            </label>

            <select id="existing_tenant" name="existing_tenant_id"
                class="w-full rounded-lg border border-gray-300 px-3 py-2">

                <option value="">
                    -- Select Existing Tenant --
                </option>

                @foreach($tenants as $tenant)

                    <option value="{{ $tenant->id }}" data-code="{{ $tenant->tenant_code }}" data-name="{{ $tenant->name }}"
                        data-nik="{{ $tenant->nik }}" data-phone="{{ $tenant->phone }}" data-email="{{ $tenant->email }}"
                        data-address="{{ $tenant->address }}" data-npwp="{{ $tenant->npwp }}"
                        data-emergency="{{ $tenant->emergency_contact }}" data-notes="{{ $tenant->notes }}">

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