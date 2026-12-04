{{-- Place in resources/views/asset/create.blade.php --}}
@extends('layouts.app')

@section('content')

    <div class="container mx-auto px-6 py-6">

        <x-page-header title="Create Asset" description="Add a new asset with location, condition, and category details.">
            <a href="{{ route('asset.index') }}" class="bg-gray-200 hover:bg-gray-300 text-slate-700 px-4 py-2 rounded-lg">
                Back to Assets
            </a>
        </x-page-header>

        {{-- Shown when the controller catches an S3 / database failure --}}
        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white shadow rounded-xl overflow-hidden">

            <form action="{{ route('asset.store') }}" method="POST" enctype="multipart/form-data">

                @csrf

                <div class="grid gap-6 md:grid-cols-2 p-6">

                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">Asset Details</h2>

                        <div class="space-y-5">
                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Asset Code
                                    <span class="ml-1 text-xs font-normal text-slate-400">(leave blank to auto-generate)</span>
                                </label>
                                <input type="text" name="asset_code" value="{{ old('asset_code') }}"
                                    placeholder="e.g. Kost#1 — auto-filled based on category"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                @error('asset_code')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Asset Name</label>
                                <input type="text" name="asset_name" value="{{ old('asset_name') }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                @error('asset_name')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Category</label>
                                <select name="asset_cat_id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('asset_cat_id') == $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('asset_cat_id')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Status</label>
                                <select name="status"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                    @foreach (['Available', 'Occupied', 'Maintenance', 'Reserved'] as $status)
                                        <option value="{{ $status }}" @selected(old('status') === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">Location & Notes</h2>

                        <div class="space-y-5">
                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Wilayah</label>
                                <select name="wilayah_id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                    @foreach($wilayah as $item)
                                        <option value="{{ $item->id }}" @selected(old('wilayah_id') == $item->id)>
                                            {{ $item->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('wilayah_id')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Address</label>
                                <textarea name="address" rows="3"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">{{ old('address') }}</textarea>
                                @error('address')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid gap-5 md:grid-cols-2">
                                <div>
                                    <label class="block mb-2 text-sm font-medium text-slate-700">Latitude</label>
                                    <input type="text" name="latitude" inputmode="decimal" value="{{ old('latitude') }}"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                    @error('latitude')
                                        <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block mb-2 text-sm font-medium text-slate-700">Longitude</label>
                                    <input type="text" name="longitude" inputmode="decimal" value="{{ old('longitude') }}"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                    @error('longitude')
                                        <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            {{-- Click the map to fill latitude and longitude --}}
                            <x-location.picker />

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Purchase Date</label>
                                <input type="date" name="purchase_date" value="{{ old('purchase_date') }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                @error('purchase_date')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Acquisition Value</label>
                                @php
                                    $acquisition = old('acquisition_value');
                                    $acquisition = is_numeric($acquisition)
                                        ? 'Rp ' . number_format((int) round((float) $acquisition), 0, ',', '.')
                                        : '';
                                @endphp
                                {{-- Shown as "Rp 5.000.000"; the form submits plain digits (5000000). --}}
                                <input type="text" name="acquisition_value" inputmode="numeric" data-currency
                                    autocomplete="off" placeholder="Rp 0" value="{{ $acquisition }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                @error('acquisition_value')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Notes</label>
                                <textarea name="notes" rows="4"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">{{ old('notes') }}</textarea>
                                @error('notes')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6 md:col-span-2">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">Asset Photo</h2>

                        <div class="space-y-5">
                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Upload Photo
                                </label>

                                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">

                                <p class="text-xs text-slate-500 mt-2">
                                    JPG, JPEG, PNG, or WEBP. Maximum 5 MB per photo, up to 5 photos.
                                </p>

                                @error('photos')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                                @error('photos.*')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                </div>

                <div
                    class="border-t border-slate-200 bg-slate-50 px-6 py-5 flex flex-col gap-3 md:flex-row md:justify-end md:items-center">
                    <a href="{{ route('asset.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">
                        Save Asset
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Rupiah inputs. Add the attribute data-currency to any text input to get "Rp 5.000.000"
         on screen while the form submits plain digits (5000000). Safe to include twice. --}}
    <script>
        (function () {
            if (window.__currencyInputsReady) return;
            window.__currencyInputsReady = true;

            const digitsOnly = (text) => (text || '').replace(/\D/g, '');
            const render = (digits) => {
                const clean = digits.replace(/^0+(?=\d)/, '');
                return clean ? 'Rp ' + clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
            };

            function format(input) {
                const caret = input.selectionStart ?? input.value.length;
                const digitsBeforeCaret = digitsOnly(input.value.slice(0, caret)).length;

                input.value = render(digitsOnly(input.value));

                let position = 0;
                let seen = 0;
                while (position < input.value.length && seen < digitsBeforeCaret) {
                    if (/\d/.test(input.value[position])) seen++;
                    position++;
                }
                input.setSelectionRange(position, position);
            }

            document.querySelectorAll('input[data-currency]').forEach((input) => {
                const start = /^\d+\.\d+$/.test(input.value) ? input.value.split('.')[0] : digitsOnly(input.value);
                input.value = render(start);

                input.addEventListener('input', () => format(input));

                const form = input.form;
                if (form && !form.dataset.currencyBound) {
                    form.dataset.currencyBound = '1';
                    form.addEventListener('submit', () => {
                        form.querySelectorAll('input[data-currency]').forEach((field) => {
                            field.value = digitsOnly(field.value);
                        });
                    });
                }
            });
        })();
    </script>

@endsection
