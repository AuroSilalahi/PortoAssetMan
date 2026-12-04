<div class="bg-white rounded-xl shadow-sm p-6 mt-6">

    <h2 class="text-lg font-semibold mb-6">
        Payment Information
    </h2>

    <div class="mb-6">

        <label class="inline-flex items-center gap-2">

            <input type="checkbox" id="receive_payment" name="receive_payment" value="1" {{ old('receive_payment') ? 'checked' : '' }}>

            <span>
                Receive Payment Now
            </span>

        </label>

    </div>

    <div id="payment-form" class="hidden">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            {{-- Payment Date --}}
            <div>

                <label class="block mb-2 text-sm font-medium">

                    Payment Date

                </label>

                <input type="date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                    focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                    focus:bg-white transition">

            </div>

            {{-- Payment Method --}}
            <div>

                <label class="block mb-2 text-sm font-medium">

                    Payment Method

                </label>

                <select name="payment_method" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                    focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                    focus:bg-white transition ">

                    <option value="">Choose Method</option>

                    <option value="Cash" @selected(old('payment_method') === 'Cash')>Cash</option>

                    <option value="Transfer" @selected(old('payment_method') === 'Transfer')>Transfer</option>

                    <option value="QRIS" @selected(old('payment_method') === 'QRIS')>QRIS</option>

                    <option value="Virtual Account" @selected(old('payment_method') === 'Virtual Account')>
                        Virtual Account
                    </option>

                </select>

            </div>

            {{-- Payment Amount --}}
            <div>

                <label class="block mb-2 text-sm font-medium">

                    Payment Amount

                </label>

                <div class="flex">

                    <span class="inline-flex items-center px-3 border rounded-l-lg bg-gray-100 ">

                        Rp

                    </span>

                    <input type="text" id="paid_amount" name="paid_amount" value="{{ old('paid_amount') }}" class="w-full rounded-r-lg border border-gray-300 bg-gray-50 px-3 py-2
                                                    focus:border-blue-500 focus:ring-2 focus:ring-blue-200
                                                    focus:bg-white transition">

                </div>

            </div>

            {{-- Payment Proof --}}
            <div>

                <label class="block mb-2 text-sm font-medium">
                    Payment Proof
                </label>

                <div class="flex">

                    <div id="payment-file-preview"
                        class="flex-1 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-500 truncate">

                        📄 No file selected

                    </div>

                    <label for="payment_proof" id="payment-file-button"
                        class="cursor-pointer rounded-r-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700 transition whitespace-nowrap">

                        Choose File

                    </label>

                </div>

                <input type="file" id="payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" class="hidden">

            </div>

        </div>
    </div>
</div>