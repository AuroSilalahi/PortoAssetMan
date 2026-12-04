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

                <option value="Weekly" @selected(old('billing_cycle') === 'Weekly')>Weekly</option>
                <option value="Monthly" @selected(old('billing_cycle') === 'Monthly')>Monthly</option>
                <option value="Yearly" @selected(old('billing_cycle') === 'Yearly')>Yearly</option>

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
                            focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:bg-white transition"
                    placeholder="0">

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

            <p class="mt-1 text-xs text-gray-500">
                A start date in the future creates a Pending contract and the asset is Reserved.
                If nothing is paid within
                {{ \App\Models\Rental::PENDING_HOLD_DAYS['Weekly'] }} day (Weekly),
                {{ \App\Models\Rental::PENDING_HOLD_DAYS['Monthly'] }} days (Monthly) or
                {{ \App\Models\Rental::PENDING_HOLD_DAYS['Yearly'] }} days (Yearly) after the start date,
                the booking is released automatically.
            </p>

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
                            focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:bg-white transition"
                    placeholder="0">

            </div>
        </div>

    </div>

</div>